<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $headerName = (string) config('notifications.idempotency.header', 'Idempotency-Key');
        $key = trim((string) $request->header($headerName));

        if ($key === '') {
            return $next($request);
        }

        $bodyHash = hash('sha256', $request->getContent() ?: '');

        if ($cached = $this->idempotency->lookup($key)) {
            if (($cached['body_hash'] ?? null) !== $bodyHash) {
                return new JsonResponse([
                    'error'   => 'idempotency_conflict',
                    'message' => 'Idempotency-Key was reused with a different request body.',
                ], 409);
            }

            return new JsonResponse(
                $cached['response_body'] ?? ['status' => 'duplicate'],
                $cached['response_status'] ?? 200,
                ['Idempotency-Replayed' => '1']
            );
        }

        if (! $this->idempotency->reserve($key, $bodyHash)) {
            return new JsonResponse([
                'error'   => 'idempotency_in_progress',
                'message' => 'A previous request with the same Idempotency-Key is still being processed.',
            ], 409);
        }

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            $this->idempotency->release($key);
            throw $e;
        }

        if ($response->isSuccessful() || $response->isRedirection()) {
            $payload = null;
            if ($response instanceof JsonResponse) {
                $payload = $response->getData(true);
            } else {
                $decoded = json_decode((string) $response->getContent(), true);
                if (is_array($decoded)) {
                    $payload = $decoded;
                }
            }

            $this->idempotency->complete($key, [
                'body_hash'       => $bodyHash,
                'response_status' => $response->getStatusCode(),
                'response_body'   => $payload,
            ]);
        } else {
            $this->idempotency->release($key);
        }

        return $response;
    }
}
