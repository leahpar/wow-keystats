<?php

namespace App\Service;

use App\DTO\Character;
use App\DTO\Dungeon;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class RaiderIoApiService implements ApiServiceInterface
{
    private const BASE_URL = 'https://raider.io/api/v1';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly RateLimiterService $rateLimiter
    ) {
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
            $url = sprintf('%s/characters/profile', self::BASE_URL);
            $fields = 'mythic_plus_scores_by_season:current,mythic_plus_best_runs';
            
            $response = $this->makeRequest($url, [
                'region' => $character->region,
                'realm' => $character->realm,
                'name' => $character->name,
                'fields' => $fields
            ]);

            return $this->adaptSeasonDataFormat($response);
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
            $url = sprintf('%s/characters/profile', self::BASE_URL);
            $fields = 'mythic_plus_recent_runs';
            
            $response = $this->makeRequest($url, [
                'region' => $character->region,
                'realm' => $character->realm,
                'name' => $character->name,
                'fields' => $fields
            ]);

            return $this->adaptWeeklyDataFormat($response);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getCharacterProfileByName(string $name, string $realm, string $region = 'eu'): ?array
    {
        try {
            $url = sprintf('%s/characters/profile', self::BASE_URL);
            
            return $this->makeRequest($url, [
                'region' => $region,
                'realm' => $realm,
                'name' => $name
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
        // Raider.IO n'a pas d'endpoint pour lister tous les donjons
        // On retourne une liste statique basée sur la saison actuelle
        return $this->getStaticDungeonList();
    }

    /**
     * @return Dungeon[]
     */
    public function getSeasonDungeons(int $seasonId): array
    {
        // Même logique que getAllDungeons pour Raider.IO
        return $this->getStaticDungeonList();
    }

    /**
     * @return array<string, mixed>
     */
    public function getGuildRoster(string $guildName, string $realm, string $region = 'eu'): array
    {
        // Raider.IO n'expose pas d'endpoint pour le roster de guilde via l'API publique
        throw new \RuntimeException('Guild roster endpoint not available in Raider.IO API');
    }

    /**
     * Adapte le format de données de saison de Raider.IO vers le format Blizzard
     * @param array<string, mixed> $response
     * @return array<string, mixed>
     */
    private function adaptSeasonDataFormat(array $response): array
    {
        $adapted = [
            'mythic_rating' => [
                'rating' => 0
            ],
            'best_runs' => []
        ];

        // Récupérer le score de la saison actuelle
        if (isset($response['mythic_plus_scores_by_season'][0]['scores']['all'])) {
            $adapted['mythic_rating']['rating'] = $response['mythic_plus_scores_by_season'][0]['scores']['all'];
        }

        // Adapter les meilleurs runs
        if (isset($response['mythic_plus_best_runs'])) {
            foreach ($response['mythic_plus_best_runs'] as $run) {
                $adapted['best_runs'][] = [
                    'dungeon' => [
                        'name' => $run['dungeon'] ?? ''
                    ],
                    'keystone_level' => $run['mythic_level'] ?? 0
                ];
            }
        }

        return $adapted;
    }

    /**
     * Adapte le format de données hebdomadaires de Raider.IO vers le format Blizzard
     * @param array<string, mixed> $response
     * @return array<string, mixed>
     */
    private function adaptWeeklyDataFormat(array $response): array
    {
        $adapted = [
            'current_period' => [
                'best_runs' => []
            ]
        ];

        // Adapter les runs récents (équivalent aux runs hebdomadaires)
        if (isset($response['mythic_plus_recent_runs'])) {
            foreach ($response['mythic_plus_recent_runs'] as $run) {
                $adapted['current_period']['best_runs'][] = [
                    'dungeon' => [
                        'name' => $run['dungeon'] ?? ''
                    ],
                    'keystone_level' => $run['mythic_level'] ?? 0
                ];
            }
        }

        return $adapted;
    }

    /**
     * Liste statique des donjons de la saison actuelle (TWW S1)
     * @return Dungeon[]
     */
    private function getStaticDungeonList(): array
    {
        return [
            new Dungeon(501, 'The Stonevault', 'SV'),
            new Dungeon(502, 'The Dawnbreaker', 'DAWN'),
            new Dungeon(503, 'Ara-Kara, City of Echoes', 'ARAK'),
            new Dungeon(504, 'City of Threads', 'COT'),
            new Dungeon(505, 'Mists of Tirna Scithe', 'MOTS'),
            new Dungeon(506, 'The Necrotic Wake', 'NW'),
            new Dungeon(507, 'Siege of Boralus', 'SIEGE'),
            new Dungeon(508, 'Grim Batol', 'GB')
        ];
    }

    /**
     * @param array<string, mixed> $queryParams
     * @return array<string, mixed>
     */
    private function makeRequest(string $url, array $queryParams = []): array
    {
        // Appliquer le rate limiting (100 req/min recommandé)
        $this->rateLimiter->throttle('raiderio_api');
        
        $response = $this->httpClient->request('GET', $url, [
            'query' => $queryParams,
        ]);

        return $response->toArray();
    }
}