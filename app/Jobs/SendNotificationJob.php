<?php

namespace App\Jobs;

use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Models\NotificationEvent;
use App\Services\DeduplicationService;
use App\Services\Providers\ProviderPermanentException;
use App\Services\Providers\ProviderRegistry;
use App\Services\Providers\ProviderTransientException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SendNotificationJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 5;

    public bool $afterCommit = true;

    public function backoff(): array
    {
        return (array) config('notifications.retries.backoff', [5, 30, 120, 300, 900]);
    }

    public function __construct(public readonly string $notificationId)
    {
    }

    public function uniqueId(): string
    {
        return 'notification:' . $this->notificationId;
    }

    public function uniqueFor(): int
    {
        return 3600;
    }

    public function handle(ProviderRegistry $providers, DeduplicationService $dedup): void
    {
        $notification = Notification::find($this->notificationId);
        if (! $notification) {
            Log::warning('SendNotificationJob: notification not found', ['id' => $this->notificationId]);
            return;
        }

        if ($notification->status === NotificationStatus::Sent
            || $notification->status === NotificationStatus::Delivered
        ) {
            Log::info('SendNotificationJob: already terminal/sent, skipping', [
                'id' => $this->notificationId,
                'status' => $notification->status->value,
            ]);
            return;
        }

        if ($notification->status === NotificationStatus::Dropped) {
            Log::info('SendNotificationJob: already dropped, skipping', ['id' => $this->notificationId]);
            return;
        }

        if (! $dedup->acquire($this->notificationId)) {
            Log::info('SendNotificationJob: dedup says already sent by another worker', [
                'id' => $this->notificationId,
            ]);
            return;
        }

        $notification->attempts = ($notification->attempts ?? 0) + 1;
        $notification->save();

        try {
            $provider = $providers->for($notification->channel);
            $result   = $provider->send($notification);

            $notification->status              = NotificationStatus::Sent;
            $notification->sent_at             = now();
            $notification->provider_message_id = $result->providerMessageId;
            $notification->last_error          = null;
            $notification->save();

            NotificationEvent::create([
                'id'              => (string) Str::uuid(),
                'notification_id' => $notification->id,
                'event'           => 'sent',
                'metadata'        => [
                    'provider'            => $result->providerName,
                    'provider_message_id' => $result->providerMessageId,
                    'attempt'             => $notification->attempts,
                ],
                'occurred_at'     => now(),
            ]);
        } catch (ProviderPermanentException $e) {
            $this->markDropped($notification, $e);
            // Acked: do not throw, queue must not retry.
            return;
        } catch (ProviderTransientException $e) {
            $dedup->release($this->notificationId);
            $notification->last_error = $e->getMessage();
            $notification->save();

            if ($notification->attempts >= $this->tries) {
                $this->markDropped($notification, $e);
                return;
            }

            // Will be retried by the queue worker according to $backoff.
            throw $e;
        } catch (Throwable $e) {
            $dedup->release($this->notificationId);
            $notification->last_error = $e->getMessage();
            $notification->save();
            throw $e;
        }
    }

    public function failed(Throwable $e): void
    {
        $notification = Notification::find($this->notificationId);
        if ($notification && $notification->status === NotificationStatus::Queued) {
            $this->markDropped($notification, $e);
        }
    }

    private function markDropped(Notification $notification, Throwable $e): void
    {
        $notification->status     = NotificationStatus::Dropped;
        $notification->dropped_at = now();
        $notification->last_error = substr($e->getMessage(), 0, 1000);
        $notification->save();

        NotificationEvent::create([
            'id'              => (string) Str::uuid(),
            'notification_id' => $notification->id,
            'event'           => 'dropped',
            'metadata'        => [
                'reason'  => $e->getMessage(),
                'attempt' => $notification->attempts,
            ],
            'occurred_at'     => now(),
        ]);
    }
}
