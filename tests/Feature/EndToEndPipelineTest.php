<?php

namespace Tests\Feature;

use App\Enums\Channel;
use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Models\NotificationBatch;
use App\Services\Providers\MockSmsProvider;
use App\Services\Providers\NotificationProviderContract;
use App\Services\Providers\ProviderRegistry;
use App\Services\Providers\ProviderResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EndToEndPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_pipeline_bulk_dispatch_to_delivered_status(): void
    {
        $sent = [];
        $registry = new ProviderRegistry();
        $registry->register(Channel::Sms, new class($sent) implements NotificationProviderContract {
            public function __construct(public array &$sent) {}
            public function name(): string { return 'spy-sms'; }
            public function send(\App\Models\Notification $n): ProviderResult {
                $id = 'pmid-' . count($this->sent);
                $this->sent[] = ['notification_id' => $n->id, 'recipient' => $n->recipient, 'pmid' => $id];
                return new ProviderResult($id, $this->name());
            }
        });
        $registry->register(Channel::Email, app(\App\Services\Providers\MockEmailProvider::class));
        $this->app->instance(ProviderRegistry::class, $registry);

        $resp = $this->withHeader('Idempotency-Key', 'e2e-1')
            ->postJson('/api/notifications/bulk', [
                'channel'  => 'sms',
                'priority' => 'transactional',
                'message'  => 'Code 0001',
                'recipients' => [
                    ['subscriber_id' => 'alpha', 'address' => '+15551111111'],
                    ['subscriber_id' => 'beta',  'address' => '+15552222222'],
                    ['subscriber_id' => 'alpha', 'address' => '+15553333333'],
                ],
            ])->assertStatus(202);

        $batchId = $resp->json('batch_id');
        $this->assertSame(1, NotificationBatch::query()->count());
        $this->assertSame(3, Notification::query()->where('batch_id', $batchId)->count());
        $this->assertCount(3, $sent, 'Provider was called for every recipient (sync queue)');

        $sentRows = Notification::query()->where('status', NotificationStatus::Sent->value)->get();
        $this->assertSame(3, $sentRows->count());

        foreach ($sent as $row) {
            $this->postJson("/api/webhooks/providers/spy-sms", [
                'provider_message_id' => $row['pmid'],
                'event'               => 'delivered',
            ])->assertOk();
        }

        $alpha = $this->getJson('/api/subscribers/alpha/notifications')->assertOk()->json();
        $this->assertSame(2, $alpha['count']);
        foreach ($alpha['items'] as $item) {
            $this->assertSame('delivered', $item['status']);
        }
    }
}
