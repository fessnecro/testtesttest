<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\NotificationBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_repeated_request_with_same_key_returns_replay_and_creates_no_extra_rows(): void
    {
        $payload = [
            'channel'  => 'email',
            'priority' => 'marketing',
            'subject'  => 'Hello',
            'message'  => 'Marketing message body',
            'recipients' => [
                ['subscriber_id' => 'u-1', 'address' => 'one@example.com'],
                ['subscriber_id' => 'u-2', 'address' => 'two@example.com'],
            ],
        ];

        $first = $this->withHeader('Idempotency-Key', 'abc-123')
            ->postJson('/api/notifications/bulk', $payload)
            ->assertStatus(202);

        $second = $this->withHeader('Idempotency-Key', 'abc-123')
            ->postJson('/api/notifications/bulk', $payload)
            ->assertSuccessful();

        $this->assertSame($first->json('batch_id'), $second->json('batch_id'));
        $this->assertSame(1, NotificationBatch::query()->count());
        $this->assertSame(2, Notification::query()->count());
    }

    public function test_same_key_but_different_body_returns_conflict(): void
    {
        $this->withHeader('Idempotency-Key', 'k-1')
            ->postJson('/api/notifications/bulk', [
                'channel'    => 'sms',
                'message'    => 'first',
                'recipients' => [['subscriber_id' => 's', 'address' => '+15551112222']],
            ])->assertStatus(202);

        $this->withHeader('Idempotency-Key', 'k-1')
            ->postJson('/api/notifications/bulk', [
                'channel'    => 'sms',
                'message'    => 'DIFFERENT',
                'recipients' => [['subscriber_id' => 's', 'address' => '+15551112222']],
            ])->assertStatus(409);
    }

    public function test_batch_idempotency_persists_in_db_layer(): void
    {
        $payload = [
            'channel'    => 'sms',
            'message'    => 'code 1234',
            'recipients' => [['subscriber_id' => 's', 'address' => '+15551112222']],
        ];

        $this->withHeader('Idempotency-Key', 'db-layer-key')
            ->postJson('/api/notifications/bulk', $payload)
            ->assertStatus(202);

        \Illuminate\Support\Facades\Redis::connection()->flushdb();

        $this->withHeader('Idempotency-Key', 'db-layer-key')
            ->postJson('/api/notifications/bulk', $payload)
            ->assertSuccessful();

        $this->assertSame(1, NotificationBatch::query()->count());
    }
}
