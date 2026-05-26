<?php

namespace App\Services\Providers;

use App\Models\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MockEmailProvider implements NotificationProviderContract
{
    public function name(): string
    {
        return 'mock-email';
    }

    public function send(Notification $notification): ProviderResult
    {
        $address = $notification->recipient;

        if (! filter_var($address, FILTER_VALIDATE_EMAIL)) {
            throw new ProviderPermanentException("Invalid email: {$address}");
        }

        $failRate = (float) config('notifications.providers.fail_rate', 0.15);
        if (mt_rand(0, 9999) / 10000.0 < $failRate) {
            throw new ProviderTransientException('Mock Email gateway transient error');
        }

        $messageId = 'eml_' . Str::ulid();
        Log::info('[MockEmailProvider] dispatched', [
            'notification_id'     => $notification->id,
            'recipient'           => $address,
            'provider_message_id' => $messageId,
        ]);

        return new ProviderResult($messageId, $this->name());
    }
}
