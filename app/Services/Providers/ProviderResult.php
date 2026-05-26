<?php

namespace App\Services\Providers;

final readonly class ProviderResult
{
    public function __construct(
        public string $providerMessageId,
        public string $providerName,
    ) {
    }
}
