<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\Lazy;

class ApiServiceFactory
{
    public function __construct(
        #[Autowire(env: 'API_PROVIDER')]
        private readonly string $apiProvider,
        #[Lazy]
        private readonly BlizzardApiService $blizzardApiService,
        #[Lazy]
        private readonly RaiderIoApiService $raiderIoApiService
    ) {
    }

    public function create(?string $apiProvider = null): ApiServiceInterface
    {
        return match (strtolower($apiProvider ?? $this->apiProvider)) {
            'raiderio' => $this->raiderIoApiService,
            'blizzard' => $this->blizzardApiService,
            default => throw new \InvalidArgumentException(sprintf(
                'Unsupported API provider: %s. Supported providers are: "raiderio", "blizzard".',
                $this->apiProvider
            )),
        };
    }
}
