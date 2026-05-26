<?php

namespace App\Http\Controllers\Api;

use App\Enums\NotificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\NotificationEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProviderWebhookController extends Controller
{
    public function __invoke(Request $request, string $provider): JsonResponse
    {
        $data = $request->validate([
            'provider_message_id' => 'nullable|string|max:128',
            'notification_id'     => 'nullable|uuid',
            'event'               => 'required|string|in:delivered,failed,bounced',
            'reason'              => 'nullable|string|max:512',
            'occurred_at'         => 'nullable|date',
        ]);

        if (empty($data['provider_message_id']) && empty($data['notification_id'])) {
            return new JsonResponse([
                'error' => 'missing_identifier',
                'message' => 'Either provider_message_id or notification_id must be supplied.',
            ], 422);
        }

        $query = Notification::query();
        if (! empty($data['notification_id'])) {
            $query->where('id', $data['notification_id']);
        } else {
            $query->where('provider_message_id', $data['provider_message_id']);
        }

        $notification = $query->first();
        if (! $notification) {
            return new JsonResponse(['error' => 'notification_not_found'], 404);
        }

        $occurredAt = isset($data['occurred_at']) ? \Carbon\Carbon::parse($data['occurred_at']) : now();

        DB::transaction(function () use ($notification, $data, $occurredAt, $provider): void {
            $newStatus = match ($data['event']) {
                'delivered'         => NotificationStatus::Delivered,
                'failed', 'bounced' => NotificationStatus::Dropped,
            };

            if (
                $notification->status === NotificationStatus::Delivered
                || $notification->status === NotificationStatus::Dropped
            ) {
                return;
            }

            $notification->status = $newStatus;
            if ($newStatus === NotificationStatus::Delivered) {
                $notification->delivered_at = $occurredAt;
            } else {
                $notification->dropped_at = $occurredAt;
                $notification->last_error = $data['reason'] ?? 'provider reported failure';
            }
            $notification->save();

            NotificationEvent::create([
                'id'              => (string) Str::uuid(),
                'notification_id' => $notification->id,
                'event'           => $data['event'],
                'metadata'        => [
                    'provider' => $provider,
                    'reason'   => $data['reason'] ?? null,
                ],
                'occurred_at'     => $occurredAt,
            ]);
        });

        return new JsonResponse(['status' => 'ok']);
    }
}
