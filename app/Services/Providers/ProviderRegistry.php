<?php

namespace App\Services\Providers;

use App\Enums\Channel;
use RuntimeException;

class ProviderRegistry
{
    /** @var array<string, NotificationProviderContract> */
    private array $providers = [];

    public function register(Channel $channel, NotificationProviderContract $provider): void
    {
        $this->providers[$channel->value] = $provider;
    }

    public function for(Channel $channel): NotificationProviderContract
    {
        if (! isset($this->providers[$channel->value])) {
            throw new RuntimeException("No provider registered for channel {$channel->value}");
        }
        return $this->providers[$channel->value];
    }
}
