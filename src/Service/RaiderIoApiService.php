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
            $fields = 'mythic_plus_scores_by_season:current,mythic_plus_best_runs,mythic_plus_highest_level_runs';
            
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
        if (isset($response['mythic_plus_scores_by_season'])) {
            foreach ($response['mythic_plus_scores_by_season'] as $season) {
                if (isset($season['scores']['all'])) {
                    $adapted['mythic_rating']['rating'] = $season['scores']['all'];
                    break; // Prendre le premier (normalement la saison actuelle)
                }
            }
        }

        // Adapter les meilleurs runs (essaie plusieurs sources)
        $runs = [];
        if (isset($response['mythic_plus_best_runs'])) {
            $runs = $response['mythic_plus_best_runs'];
        } elseif (isset($response['mythic_plus_highest_level_runs'])) {
            $runs = $response['mythic_plus_highest_level_runs'];
        } elseif (isset($response['mythic_plus_recent_runs'])) {
            // En dernier recours, utiliser les runs récents
            $runs = $response['mythic_plus_recent_runs'];
        }
        
        foreach ($runs as $run) {
            $englishName = $run['dungeon'] ?? '';
            $frenchName = $this->translateDungeonName($englishName);
            
            $adapted['best_runs'][] = [
                'dungeon' => [
                    'name' => $frenchName
                ],
                'keystone_level' => $run['mythic_level'] ?? 0
            ];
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
                $englishName = $run['dungeon'] ?? '';
                $frenchName = $this->translateDungeonName($englishName);
                
                $adapted['current_period']['best_runs'][] = [
                    'dungeon' => [
                        'name' => $frenchName
                    ],
                    'keystone_level' => $run['mythic_level'] ?? 0
                ];
            }
        }

        return $adapted;
    }

    /**
     * Liste statique des donjons de la saison actuelle (TWW S2)
     * Basée sur les donjons observés dans l'exemple Raider.IO
     * @return Dungeon[]
     */
    private function getStaticDungeonList(): array
    {
        return [
            // TWW S2 Dungeons observés dans l'exemple
            new Dungeon(499, 'Priory of the Sacred Flame', 'PSF'),
            new Dungeon(504, 'Darkflame Cleft', 'DFC'),
            new Dungeon(382, 'Theater of Pain', 'TOP'),
            new Dungeon(370, 'Mechagon Workshop', 'WORK'),
            new Dungeon(247, 'The MOTHERLODE!!', 'ML'),
            new Dungeon(525, 'Operation: Floodgate', 'FLOOD'),
            new Dungeon(500, 'The Rookery', 'ROOK'),
            new Dungeon(506, 'Cinderbrew Meadery', 'BREW'),
        ];
    }

    /**
     * Traduit les noms de donjons anglais (Raider.IO) vers français (pour correspondre au fichier dungeons.json)
     */
    private function translateDungeonName(string $englishName): string
    {
        $translations = [
            // TWW S2 Dungeons
            'Priory of the Sacred Flame' => 'Prieuré de la Flamme sacrée',
            'Darkflame Cleft' => 'Faille de Flamme-Noire',
            'Theater of Pain' => 'Théâtre de la Souffrance',
            'Mechagon Workshop' => 'Opération Mécagone - L\'atelier',
            'The MOTHERLODE!!' => 'Le Filon',
            'Operation: Floodgate' => 'Opération Vannes ouvertes',
            'The Rookery' => 'La colonie',
            'Cinderbrew Meadery' => 'Hydromellerie de Brassecendre',
            
            // Autres donjons parfois présents
            'The Stonevault' => 'La Cavepierre',
            'The Dawnbreaker' => 'Le Brise-Aube',
            'Ara-Kara, City of Echoes' => 'Ara-Kara, la cité des Échos',
            'City of Threads' => 'Cité des Fils',
            'Mists of Tirna Scithe' => 'Brumes de Tirna Scithe',
            'The Necrotic Wake' => 'Sillage nécrotique',
            'Siege of Boralus' => 'Siège de Boralus',
            'Grim Batol' => 'Grim Batol',
        ];

        return $translations[$englishName] ?? $englishName;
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

    public function getProviderName(): string
    {
        return 'raiderio';
    }
}
