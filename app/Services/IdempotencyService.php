<?php

namespace App\Services;

use Illuminate\Contracts\Redis\Connection;
use Illuminate\Support\Facades\Redis;

class IdempotencyService
{
    private const STATE_PENDING   = 'pending';
    private const STATE_COMPLETED = 'completed';

    public function __construct(private readonly ?Connection $redis = null)
    {
    }

    public function lookup(string $key): ?array
    {
        $raw = $this->connection()->get($this->cacheKey($key));
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || ($decoded['state'] ?? null) !== self::STATE_COMPLETED) {
            return null;
        }

        return $decoded;
    }

    public function reserve(string $key, string $bodyHash): bool
    {
        $ttl = (int) config('notifications.idempotency.ttl', 86400);

        $payload = json_encode([
            'state'     => self::STATE_PENDING,
            'body_hash' => $bodyHash,
            'reserved_at' => now()->toIso8601String(),
        ], JSON_UNESCAPED_UNICODE);

        $result = $this->connection()->set(
            $this->cacheKey($key),
            $payload,
            'EX',
            max($ttl, 60),
            'NX'
        );

        return ! empty($result);
    }

    public function complete(string $key, array $data): void
    {
        $ttl = (int) config('notifications.idempotency.ttl', 86400);
        $payload = json_encode(array_merge($data, [
            'state'        => self::STATE_COMPLETED,
            'completed_at' => now()->toIso8601String(),
        ]), JSON_UNESCAPED_UNICODE);

        $this->connection()->setex($this->cacheKey($key), max($ttl, 60), $payload);
    }

    public function release(string $key): void
    {
        $this->connection()->del($this->cacheKey($key));
    }

    private function cacheKey(string $key): string
    {
        $prefix = (string) config('notifications.idempotency.cache_prefix', 'idem:');
        return $prefix . $key;
    }

    private function connection(): Connection
    {
        return $this->redis ?? Redis::connection();
    }
}
