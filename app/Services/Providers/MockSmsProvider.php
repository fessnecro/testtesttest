<?php

namespace App\Services\Providers;

use App\Models\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MockSmsProvider implements NotificationProviderContract
{
    public function name(): string
    {
        return 'mock-sms';
    }

    public function send(Notification $notification): ProviderResult
    {
        $address = $notification->recipient;

        if (! $this->looksLikePhone($address)) {
            throw new ProviderPermanentException("Invalid phone number: {$address}");
        }

        $failRate = (float) config('notifications.providers.fail_rate', 0.15);
        if (mt_rand(0, 9999) / 10000.0 < $failRate) {
            throw new ProviderTransientException('Mock SMS gateway transient error');
        }

        $messageId = 'sms_' . Str::ulid();
        Log::info('[MockSmsProvider] dispatched', [
            'notification_id'     => $notification->id,
            'recipient'           => $address,
            'provider_message_id' => $messageId,
        ]);

        return new ProviderResult($messageId, $this->name());
    }

    private function looksLikePhone(string $address): bool
    {
        return (bool) preg_match('/^\+?[1-9]\d{6,14}$/', $address);
    }
}
