<?php

namespace App\Service;

use App\DTO\Character;
use App\DTO\Dungeon;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class BlizzardApiService implements ApiServiceInterface
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly BlizzardAuthService $authService,
        private readonly RateLimiterService $rateLimiter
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
    public function getMythicKeystoneDungeonIndex(): array
    {
        $url = sprintf(
            '%s/data/wow/mythic-keystone/dungeon/index',
            $this->authService->getApiBaseUrl()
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
        return $this->getCharacterProfileByName(
            $character->name,
            $character->realm,
            $character->region
        );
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
     * @return array<string, mixed>|null
     */
    public function getCharacterWeeklyData(Character $character): ?array
    {
        try {
            return $this->getCharacterMythicPlusProfile(
                $character->realm,
                $character->name
            );
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getCharacterProfileByName(string $name, string $realm, string $region = 'eu'): ?array
    {
        $url = sprintf(
            '%s/profile/wow/character/%s/%s',
            $this->authService->getApiBaseUrl(),
            strtolower(str_replace(' ', '-', $realm)),
            strtolower($name)
        );

        try {
            return $this->makeRequest($url, [
                'namespace' => "profile-{$region}",
                'locale' => 'fr_FR',
            ]);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * @return Dungeon[]
     */
    public function getAllDungeons(): array
    {
        $indexData = $this->getMythicKeystoneDungeonIndex();
        
        if (!isset($indexData['dungeons'])) {
            return [];
        }

        $dungeons = [];
        foreach ($indexData['dungeons'] as $dungeonRef) {
            $dungeonId = $dungeonRef['id'];
            $dungeonName = $dungeonRef['name'] ?? null;
            
            if ($dungeonName) {
                $dungeons[] = new Dungeon(
                    $dungeonId,
                    $this->generateShortName($dungeonName),
                    $dungeonName,
                );
            }
        }

        return $dungeons;
    }

    /**
     * @return array<string, mixed>
     */
    public function getGuildRoster(string $guildName, string $realm, string $region = 'eu'): array
    {
        $url = sprintf(
            '%s/data/wow/guild/%s/%s/roster',
            $this->authService->getApiBaseUrl(),
            strtolower(str_replace(' ', '-', $realm)),
            strtolower(str_replace(' ', '-', $guildName))
        );

        return $this->makeRequest($url, [
            'namespace' => "profile-{$region}",
            'locale' => 'fr_FR',
        ]);
    }

    /**
     * @return Dungeon[]
     */
    public function getSeasonDungeons(int $seasonId): array
    {
        $seasonData = $this->getMythicKeystoneSeason($seasonId);
        
        if (!isset($seasonData['dungeons'])) {
            return [];
        }

        $dungeons = [];
        foreach ($seasonData['dungeons'] as $dungeonRef) {
            $dungeonId = $dungeonRef['id'];
            $dungeonData = $this->getMythicKeystoneDungeon($dungeonId);
            
            if (isset($dungeonData['name'])) {
                $dungeons[] = new Dungeon(
                    $dungeonId,
                    $this->generateShortName($dungeonData['name']),
                    $dungeonData['name'],
                );
            }
        }

        return $dungeons;
    }

    private function generateShortName(string $fullName): string
    {
        // Génère un nom court basé sur les initiales ou des règles spécifiques
        $words = explode(' ', $fullName);
        
        if (count($words) === 1) {
            return substr($fullName, 0, 4);
        }
        
        $shortName = '';
        foreach ($words as $word) {
            if (strlen($word) > 2) { // Ignorer les mots courts comme "de", "la", etc.
                $shortName .= strtoupper(substr($word, 0, 1));
            }
        }
        
        return $shortName ?: substr($fullName, 0, 4);
    }

    /**
     * @param array<string, mixed> $queryParams
     * @return array<string, mixed>
     */
    private function makeRequest(string $url, array $queryParams = []): array
    {
        // Appliquer le rate limiting avant chaque requête
        $this->rateLimiter->throttle('blizzard_api');
        
        $response = $this->httpClient->request('GET', $url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->authService->getAccessToken(),
            ],
            'query' => $queryParams,
        ]);

        return $response->toArray();
    }

    public function getProviderName(): string
    {
        return 'blizzard';
    }
}
