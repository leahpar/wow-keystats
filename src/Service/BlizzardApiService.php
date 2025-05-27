<?php

namespace App\Service;

use App\DTO\Character;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class BlizzardApiService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly BlizzardAuthService $authService
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getCharacterMythicPlusProfile(string $realm, string $characterName): array
    {
        $url = sprintf(
            '%s/profile/wow/character/%s/%s/mythic-keystone-profile',
            $this->authService->getApiBaseUrl(),
            strtolower(str_replace(' ', '-', $realm)),
            strtolower($characterName)
        );

        return $this->makeRequest($url, [
            'namespace' => 'profile-eu',
            'locale' => 'fr_FR',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getCharacterMythicPlusSeasonProfile(string $realm, string $characterName, int $seasonId): array
    {
        $url = sprintf(
            '%s/profile/wow/character/%s/%s/mythic-keystone-profile/season/%d',
            $this->authService->getApiBaseUrl(),
            strtolower(str_replace(' ', '-', $realm)),
            strtolower($characterName),
            $seasonId
        );

        return $this->makeRequest($url, [
            'namespace' => 'profile-eu',
            'locale' => 'fr_FR',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getMythicKeystoneSeason(int $seasonId): array
    {
        $url = sprintf(
            '%s/data/wow/mythic-keystone/season/%d',
            $this->authService->getApiBaseUrl(),
            $seasonId
        );

        return $this->makeRequest($url, [
            'namespace' => 'dynamic-eu',
            'locale' => 'fr_FR',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getMythicKeystoneDungeon(int $dungeonId): array
    {
        $url = sprintf(
            '%s/data/wow/mythic-keystone/dungeon/%d',
            $this->authService->getApiBaseUrl(),
            $dungeonId
        );

        return $this->makeRequest($url, [
            'namespace' => 'dynamic-eu',
            'locale' => 'fr_FR',
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getCharacterProfile(Character $character): ?array
    {
        $url = sprintf(
            '%s/profile/wow/character/%s/%s',
            $this->authService->getApiBaseUrl(),
            $character->getRealmSlug(),
            strtolower($character->name)
        );

        try {
            return $this->makeRequest($url, [
                'namespace' => 'profile-eu',
                'locale' => 'fr_FR',
            ]);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getCharacterSeasonData(Character $character, int $seasonId): ?array
    {
        try {
            return $this->getCharacterMythicPlusSeasonProfile(
                $character->realm,
                $character->name,
                $seasonId
            );
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * @param array<string, mixed> $queryParams
     * @return array<string, mixed>
     */
    private function makeRequest(string $url, array $queryParams = []): array
    {
        $queryParams['access_token'] = $this->authService->getAccessToken();

        $response = $this->httpClient->request('GET', $url, [
            'query' => $queryParams,
        ]);

        return $response->toArray();
    }
}