<?php

namespace App\Services\Providers;

use App\Models\Notification;

interface NotificationProviderContract
{
    public function send(Notification $notification): ProviderResult;

    public function name(): string;
}
