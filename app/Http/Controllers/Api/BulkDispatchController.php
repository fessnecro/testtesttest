<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkDispatchRequest;
use App\Services\NotificationDispatcher;
use Illuminate\Http\JsonResponse;

class BulkDispatchController extends Controller
{
    public function __invoke(BulkDispatchRequest $request): JsonResponse
    {
        $idempotencyKey = $request->header(
            (string) config('notifications.idempotency.header', 'Idempotency-Key')
        );

        $batch = $this->dispatcher->dispatchBulk(
            channel:       $request->channel(),
            priority:      $request->priority(),
            message:       $request->message(),
            subject:       $request->subject(),
            recipients:    $request->recipients(),
            idempotencyKey: is_string($idempotencyKey) ? $idempotencyKey : null,
            requestedBy:   $request->requestedBy(),
        );

        return new JsonResponse([
            'batch_id'         => $batch->id,
            'channel'          => $batch->channel->value,
            'priority'         => $batch->priority->value,
            'recipients_total' => $batch->recipients_total,
            'status'           => 'accepted',
        ], 202);
    }
}
