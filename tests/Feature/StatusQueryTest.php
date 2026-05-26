<?php

namespace Tests\Feature;

use App\Enums\Channel;
use App\Enums\NotificationStatus;
use App\Enums\Priority;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StatusQueryTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_all_notifications_for_subscriber(): void
    {
        $this->seed('sub-A', NotificationStatus::Queued);
        $this->seed('sub-A', NotificationStatus::Delivered);
        $this->seed('sub-B', NotificationStatus::Delivered);

        $response = $this->getJson('/api/subscribers/sub-A/notifications')->assertOk();

        $response->assertJsonPath('subscriber_id', 'sub-A');
        $this->assertSame(2, $response->json('count'));
    }

    public function test_status_filter_narrows_results(): void
    {
        $this->seed('sub-X', NotificationStatus::Queued);
        $this->seed('sub-X', NotificationStatus::Delivered);
        $this->seed('sub-X', NotificationStatus::Dropped);

        $delivered = $this->getJson('/api/subscribers/sub-X/notifications?status=delivered')
            ->assertOk()
            ->json();

        $this->assertSame(1, $delivered['count']);
        $this->assertSame('delivered', $delivered['items'][0]['status']);
    }

    private function seed(string $subscriberId, NotificationStatus $status): Notification
    {
        return Notification::create([
            'id'            => (string) Str::uuid(),
            'subscriber_id' => $subscriberId,
            'recipient'     => 'x@y.z',
            'channel'       => Channel::Email,
            'priority'      => Priority::Marketing,
            'status'        => $status,
            'payload'       => ['message' => 'm'],
            'attempts'      => 0,
        ]);
    }
}
