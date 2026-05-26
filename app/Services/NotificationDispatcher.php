<?php

namespace App\Services;

use App\Enums\Channel;
use App\Enums\NotificationStatus;
use App\Enums\Priority;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Models\NotificationBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationDispatcher
{
    public function dispatchBulk(
        Channel $channel,
        Priority $priority,
        string $message,
        ?string $subject,
        array $recipients,
        ?string $idempotencyKey = null,
        ?string $requestedBy = null,
    ): NotificationBatch {
        if ($idempotencyKey) {
            $existing = NotificationBatch::query()
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use (
            $channel, $priority, $message, $subject, $recipients, $idempotencyKey, $requestedBy
        ) {
            $batch = NotificationBatch::create([
                'id'              => (string) Str::uuid(),
                'channel'         => $channel,
                'priority'        => $priority,
                'payload'         => [
                    'message' => $message,
                    'subject' => $subject,
                ],
                'idempotency_key' => $idempotencyKey,
                'recipients_total' => count($recipients),
                'requested_by'    => $requestedBy,
            ]);

            $now = now();
            $rows = [];
            $ids  = [];
            foreach ($recipients as $r) {
                $id    = (string) Str::uuid();
                $ids[] = $id;
                $rows[] = [
                    'id'            => $id,
                    'batch_id'      => $batch->id,
                    'subscriber_id' => $r['subscriber_id'],
                    'recipient'     => $r['address'],
                    'channel'       => $channel->value,
                    'priority'      => $priority->value,
                    'status'        => NotificationStatus::Queued->value,
                    'payload'       => json_encode([
                        'message' => $message,
                        'subject' => $subject,
                    ], JSON_UNESCAPED_UNICODE),
                    'attempts'      => 0,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];
            }

            foreach (array_chunk($rows, 1000) as $chunk) {
                DB::table('notifications')->insert($chunk);
            }

            foreach ($ids as $notificationId) {
                $job = new SendNotificationJob($notificationId);
                $job->onQueue($priority->queueName());
                dispatch($job);
            }

            return $batch->refresh();
        });
    }
}
