<?php

namespace App\Services;

use Illuminate\Contracts\Redis\Connection;
use Illuminate\Support\Facades\Redis;

class DeduplicationService
{

    public function acquire(string $notificationId): bool
    {
        $ttl = (int) config('notifications.dedup.ttl', 86400);
        $result = $this->connection()->set(
            $this->cacheKey($notificationId),
            (string) now()->toIso8601String(),
            'EX',
            max($ttl, 60),
            'NX'
        );

        return ! empty($result);
    }

    public function release(string $notificationId): void
    {
        $this->connection()->del($this->cacheKey($notificationId));
    }

    public function isMarked(string $notificationId): bool
    {
        return (bool) $this->connection()->exists($this->cacheKey($notificationId));
    }

    private function cacheKey(string $notificationId): string
    {
        $prefix = (string) config('notifications.dedup.cache_prefix', 'sent:');
        return $prefix . $notificationId;
    }

    private function connection(): Connection
    {
        return $this->redis ?? Redis::connection();
    }
}
