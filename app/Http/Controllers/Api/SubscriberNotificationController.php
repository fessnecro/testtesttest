<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriberNotificationController extends Controller
{
    public function __invoke(Request $request, string $subscriberId): JsonResponse
    {
        $request->validate([
            'status'  => 'nullable|string|in:queued,sent,delivered,dropped',
            'channel' => 'nullable|string|in:sms,email',
            'limit'   => 'nullable|integer|min:1|max:200',
        ]);

        $limit = (int) $request->integer('limit', 50);

        $query = Notification::query()
            ->where('subscriber_id', $subscriberId)
            ->orderByDesc('created_at');

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }
        if ($channel = $request->string('channel')->toString()) {
            $query->where('channel', $channel);
        }

        $items = $query->limit($limit)->get();

        return new JsonResponse([
            'subscriber_id' => $subscriberId,
            'count'         => $items->count(),
            'items'         => $items->map(fn (Notification $n) => [
                'id'                  => $n->id,
                'batch_id'            => $n->batch_id,
                'channel'             => $n->channel->value,
                'priority'            => $n->priority->value,
                'status'              => $n->status->value,
                'recipient'           => $n->recipient,
                'attempts'            => $n->attempts,
                'last_error'          => $n->last_error,
                'provider_message_id' => $n->provider_message_id,
                'created_at'          => optional($n->created_at)->toIso8601String(),
                'sent_at'             => optional($n->sent_at)->toIso8601String(),
                'delivered_at'        => optional($n->delivered_at)->toIso8601String(),
                'dropped_at'          => optional($n->dropped_at)->toIso8601String(),
            ])->all(),
        ]);
    }
}
