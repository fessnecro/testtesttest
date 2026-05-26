<?php

namespace Tests\Feature;

use App\Enums\Channel;
use App\Enums\NotificationStatus;
use App\Enums\Priority;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProviderWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_delivered_webhook_transitions_to_delivered(): void
    {
        $notification = $this->seedSentNotification('msg-123');

        $this->postJson('/api/webhooks/providers/mock-sms', [
            'provider_message_id' => 'msg-123',
            'event'               => 'delivered',
        ])->assertOk();

        $notification->refresh();
        $this->assertSame(NotificationStatus::Delivered, $notification->status);
        $this->assertNotNull($notification->delivered_at);
    }

    public function test_failed_webhook_transitions_to_dropped(): void
    {
        $notification = $this->seedSentNotification('msg-fail');

        $this->postJson('/api/webhooks/providers/mock-sms', [
            'provider_message_id' => 'msg-fail',
            'event'               => 'failed',
            'reason'              => 'Carrier rejected',
        ])->assertOk();

        $notification->refresh();
        $this->assertSame(NotificationStatus::Dropped, $notification->status);
        $this->assertSame('Carrier rejected', $notification->last_error);
    }

    public function test_webhook_for_unknown_message_returns_404(): void
    {
        $this->postJson('/api/webhooks/providers/mock-sms', [
            'provider_message_id' => 'missing',
            'event'               => 'delivered',
        ])->assertStatus(404);
    }

    public function test_webhook_replay_is_idempotent_once_terminal(): void
    {
        $notification = $this->seedSentNotification('msg-rep');

        $this->postJson('/api/webhooks/providers/mock-sms', [
            'provider_message_id' => 'msg-rep',
            'event'               => 'delivered',
        ])->assertOk();

        $this->postJson('/api/webhooks/providers/mock-sms', [
            'provider_message_id' => 'msg-rep',
            'event'               => 'failed',
            'reason'              => 'should be ignored',
        ])->assertOk();

        $notification->refresh();
        $this->assertSame(NotificationStatus::Delivered, $notification->status);
        $this->assertNull($notification->last_error);
    }

    private function seedSentNotification(string $providerMessageId): Notification
    {
        return Notification::create([
            'id'                  => (string) Str::uuid(),
            'subscriber_id'       => 'sub-x',
            'recipient'           => '+15550000000',
            'channel'             => Channel::Sms,
            'priority'            => Priority::Transactional,
            'status'              => NotificationStatus::Sent,
            'payload'             => ['message' => 'm'],
            'attempts'            => 1,
            'sent_at'             => now(),
            'provider_message_id' => $providerMessageId,
        ]);
    }
}
