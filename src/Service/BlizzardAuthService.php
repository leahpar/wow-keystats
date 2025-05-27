<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class BlizzardAuthService
{
    private ?string $accessToken = null;
    private ?int $tokenExpiry = null;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[Autowire('%env(BATTLENET_CLIENT_ID)%')]
        private readonly string $clientId,
        #[Autowire('%env(BATTLENET_CLIENT_SECRET)%')]
        private readonly string $clientSecret,
        private readonly string $region = 'eu'
    ) {
    }

    public function getAccessToken(): string
    {
        if ($this->accessToken && $this->tokenExpiry && time() < $this->tokenExpiry) {
            return $this->accessToken;
        }

        $this->refreshToken();
        
        return $this->accessToken;
    }

    private function refreshToken(): void
    {
        $response = $this->httpClient->request('POST', 'https://oauth.battle.net/token', [
            'headers' => [
                'Content-Type' => 'application/x-www-form-urlencoded',
            ],
            'body' => http_build_query([
                'grant_type' => 'client_credentials',
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
            ]),
        ]);

        $data = $response->toArray();
        
        $this->accessToken = $data['access_token'];
        $this->tokenExpiry = time() + $data['expires_in'] - 60; // 60s de marge
    }

    public function getApiBaseUrl(): string
    {
        return "https://{$this->region}.api.blizzard.com";
    }
}