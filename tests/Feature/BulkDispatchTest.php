<?php

namespace Tests\Feature;

use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Models\NotificationBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkDispatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_dispatch_persists_batch_and_notifications_and_returns_accepted(): void
    {
        $response = $this->postJson('/api/notifications/bulk', [
            'channel'  => 'sms',
            'priority' => 'transactional',
            'message'  => 'Your code is 4242',
            'recipients' => [
                ['subscriber_id' => 'sub-1', 'address' => '+15551112222'],
                ['subscriber_id' => 'sub-2', 'address' => '+15553334444'],
            ],
        ]);

        $response->assertStatus(202)
            ->assertJsonStructure(['batch_id', 'channel', 'priority', 'recipients_total', 'status'])
            ->assertJsonFragment([
                'channel'          => 'sms',
                'priority'         => 'transactional',
                'recipients_total' => 2,
                'status'           => 'accepted',
            ]);

        $this->assertSame(1, NotificationBatch::query()->count());
        $this->assertSame(2, Notification::query()->count());

        $this->assertSame(
            2,
            Notification::query()->where('status', NotificationStatus::Sent->value)->count()
        );
    }

    public function test_validation_rejects_unknown_channel(): void
    {
        $this->postJson('/api/notifications/bulk', [
            'channel'    => 'fax',
            'message'    => 'x',
            'recipients' => [['subscriber_id' => 's', 'address' => 'a']],
        ])->assertStatus(422);
    }

    public function test_validation_requires_at_least_one_recipient(): void
    {
        $this->postJson('/api/notifications/bulk', [
            'channel'    => 'email',
            'message'    => 'hi',
            'recipients' => [],
        ])->assertStatus(422);
    }
}
