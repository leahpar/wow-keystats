<?php

namespace App\Service;

class ApiServiceFactory
{
    public function __construct(
        private readonly string $apiProvider,
        private readonly BlizzardApiService $blizzardApiService,
        private readonly RaiderIoApiService $raiderIoApiService
    ) {
    }

    public function create(): ApiServiceInterface
    {
        return match (strtolower($this->apiProvider)) {
            'raiderio' => $this->raiderIoApiService,
            'blizzard' => $this->blizzardApiService,
            default => $this->blizzardApiService, // Fallback par défaut
        };
    }
}