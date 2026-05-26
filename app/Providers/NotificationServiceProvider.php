<?php

namespace App\Providers;

use App\Enums\Channel;
use App\Services\Providers\MockEmailProvider;
use App\Services\Providers\MockSmsProvider;
use App\Services\Providers\ProviderRegistry;
use Illuminate\Support\ServiceProvider;

class NotificationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ProviderRegistry::class, function ($app) {
            $registry = new ProviderRegistry();
            $registry->register(Channel::Sms, $app->make(MockSmsProvider::class));
            $registry->register(Channel::Email, $app->make(MockEmailProvider::class));
            return $registry;
        });
    }
}
