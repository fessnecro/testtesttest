<?php

namespace Tests\Feature;

use App\Enums\Channel;
use App\Enums\NotificationStatus;
use App\Enums\Priority;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Services\Providers\MockSmsProvider;
use App\Services\Providers\NotificationProviderContract;
use App\Services\Providers\ProviderPermanentException;
use App\Services\Providers\ProviderResult;
use App\Services\Providers\ProviderTransientException;
use App\Services\Providers\ProviderRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SendNotificationJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_send_marks_notification_as_sent_and_records_event(): void
    {
        $notification = $this->makeNotification(Channel::Sms, '+15551112222');

        (new SendNotificationJob($notification->id))->handle(
            app(ProviderRegistry::class),
            app(\App\Services\DeduplicationService::class)
        );

        $notification->refresh();
        $this->assertSame(NotificationStatus::Sent, $notification->status);
        $this->assertNotNull($notification->provider_message_id);
        $this->assertNotNull($notification->sent_at);
        $this->assertSame(1, $notification->events()->where('event', 'sent')->count());
    }

    public function test_permanent_failure_marks_notification_as_dropped(): void
    {
        $notification = $this->makeNotification(Channel::Email, 'not-an-email');

        (new SendNotificationJob($notification->id))->handle(
            app(ProviderRegistry::class),
            app(\App\Services\DeduplicationService::class)
        );

        $notification->refresh();
        $this->assertSame(NotificationStatus::Dropped, $notification->status);
        $this->assertNotNull($notification->dropped_at);
        $this->assertNotNull($notification->last_error);
        $this->assertSame(1, $notification->events()->where('event', 'dropped')->count());
    }

    public function test_transient_failure_rethrows_for_queue_retry(): void
    {
        $notification = $this->makeNotification(Channel::Sms, '+15551112222');

        $registry = new ProviderRegistry();
        $registry->register(Channel::Sms, new class implements NotificationProviderContract {
            public function name(): string { return 'flaky-sms'; }
            public function send(\App\Models\Notification $n): ProviderResult {
                throw new ProviderTransientException('Network blip');
            }
        });
        $this->app->instance(ProviderRegistry::class, $registry);

        $this->expectException(ProviderTransientException::class);
        try {
            (new SendNotificationJob($notification->id))->handle(
                $registry,
                app(\App\Services\DeduplicationService::class)
            );
        } finally {
            $notification->refresh();
            $this->assertSame(NotificationStatus::Queued, $notification->status);
            $this->assertSame(1, $notification->attempts);
            $this->assertNotNull($notification->last_error);
        }
    }

    public function test_dedup_prevents_double_send(): void
    {
        $notification = $this->makeNotification(Channel::Sms, '+15551112222');

        $callCount = 0;
        $registry = new ProviderRegistry();
        $registry->register(Channel::Sms, new class($callCount) implements NotificationProviderContract {
            public function __construct(public int &$callCount) {}
            public function name(): string { return 'counter-sms'; }
            public function send(\App\Models\Notification $n): ProviderResult {
                $this->callCount++;
                return new ProviderResult('mid-'.$this->callCount, $this->name());
            }
        });
        $this->app->instance(ProviderRegistry::class, $registry);

        $dedup = app(\App\Services\DeduplicationService::class);
        (new SendNotificationJob($notification->id))->handle($registry, $dedup);
        (new SendNotificationJob($notification->id))->handle($registry, $dedup);

        $notification->refresh();
        $this->assertSame(NotificationStatus::Sent, $notification->status);
        $this->assertSame(1, $callCount, 'Provider must be called only once thanks to dedup');
    }

    private function makeNotification(Channel $channel, string $address): Notification
    {
        return Notification::create([
            'id'            => (string) Str::uuid(),
            'subscriber_id' => 'sub-test',
            'recipient'     => $address,
            'channel'       => $channel,
            'priority'      => Priority::Transactional,
            'status'        => NotificationStatus::Queued,
            'payload'       => ['message' => 'hi'],
            'attempts'      => 0,
        ]);
    }
}
