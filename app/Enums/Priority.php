<?php

namespace App\Enums;

enum Priority: string
{
    case Transactional = 'transactional';
    case Marketing = 'marketing';

    public function queueName(): string
    {
        return match ($this) {
            self::Transactional => (string) config('notifications.queues.high'),
            self::Marketing     => (string) config('notifications.queues.low'),
        };
    }
}
