<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\CharacterData;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class MythicPlusUpdaterService
{
    public function __construct(
        private readonly ConfigurationService $configurationService,
        private readonly DataProcessorService $dataProcessorService,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir
    ) {
    }

    /**
     * @return array<CharacterData>
     */
    public function updateAllCharacters(?callable $progressCallback = null): array
    {
        $characters = $this->configurationService->getCharacters();
        $dungeons = $this->configurationService->getDungeons();
        $seasonInfo = $this->configurationService->getSeasonInfo();

        $characterDataList = $this->dataProcessorService->fetchCharacterData(
            $characters,
            $dungeons,
            $seasonInfo->id,
            $progressCallback
        );

        $this->saveCharacterData($characterDataList);

        return $characterDataList;
    }

    /**
     * @return CharacterData|null
     */
    public function updateSingleCharacter(string $characterName): ?CharacterData
    {
        $characters = $this->configurationService->getCharacters();
        $dungeons = $this->configurationService->getDungeons();
        $seasonInfo = $this->configurationService->getSeasonInfo();

        // Trouver le personnage spécifique
        $targetCharacter = null;
        foreach ($characters as $character) {
            if (strtolower($character->name) === strtolower($characterName)) {
                $targetCharacter = $character;
                break;
            }
        }

        if ($targetCharacter === null) {
            return null;
        }

        // Mettre à jour seulement ce personnage
        $characterDataList = $this->dataProcessorService->fetchCharacterData(
            [$targetCharacter],
            $dungeons,
            $seasonInfo->id
        );

        if (empty($characterDataList)) {
            return null;
        }

        // Récupérer les données existantes et les mettre à jour
        $existingData = $this->getStoredCharacterData();
        $updatedCharacterData = $characterDataList[0];

        // Remplacer ou ajouter le personnage dans les données existantes
        $updatedList = [];
        $characterUpdated = false;
        
        foreach ($existingData as $existingCharacter) {
            if (strtolower($existingCharacter->name) === strtolower($characterName)) {
                $updatedList[] = $updatedCharacterData;
                $characterUpdated = true;
            } else {
                $updatedList[] = $existingCharacter;
            }
        }

        // Si le personnage n'était pas dans les données existantes, l'ajouter
        if (!$characterUpdated) {
            $updatedList[] = $updatedCharacterData;
        }

        $this->saveCharacterData($updatedList);

        return $updatedCharacterData;
    }

    /**
     * @param array<CharacterData> $characterDataList
     */
    private function saveCharacterData(array $characterDataList): void
    {
        $dataFile = $this->projectDir . '/var/character_data.json';
        
        $data = [
            'last_update' => date('c'),
            'characters' => array_map(function (CharacterData $characterData) {
                return [
                    'name' => $characterData->name,
                    'mythic_plus_score' => $characterData->mythicPlusScore,
                    'dungeons' => array_map(function ($dungeonRun) {
                        return [
                            'dungeon_id' => $dungeonRun->dungeonId,
                            'season_best' => $dungeonRun->seasonBest,
                            'weekly_best' => $dungeonRun->weeklyBest
                        ];
                    }, $characterData->dungeons)
                ];
            }, $characterDataList)
        ];

        if (!is_dir(dirname($dataFile))) {
            mkdir(dirname($dataFile), 0755, true);
        }

        file_put_contents($dataFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /**
     * @return array<CharacterData>
     */
    public function getStoredCharacterData(): array
    {
        $dataFile = $this->projectDir . '/var/character_data.json';
        
        if (!file_exists($dataFile)) {
            return [];
        }

        $content = file_get_contents($dataFile);
        if ($content === false) {
            return [];
        }

        $data = json_decode($content, true);
        if (!is_array($data) || !isset($data['characters'])) {
            return [];
        }

        // Récupérer les personnages configurés pour obtenir les classEn
        $configuredCharacters = $this->configurationService->getCharacters();
        $charactersMap = [];
        foreach ($configuredCharacters as $character) {
            $charactersMap[$character->name] = $character;
        }

        $characterDataList = [];
        foreach ($data['characters'] as $characterInfo) {
            if (!is_array($characterInfo)) {
                continue;
            }

            $characterName = $characterInfo['name'] ?? '';
            
            // Ignorer les personnages absents de config.json
            if (!isset($charactersMap[$characterName])) {
                continue;
            }

            $configCharacter = $charactersMap[$characterName];
            
            $dungeonRuns = [];
            foreach ($characterInfo['dungeons'] ?? [] as $dungeonInfo) {
                if (!is_array($dungeonInfo)) {
                    continue;
                }
                
                $dungeonRuns[] = new \App\DTO\DungeonRun(
                    dungeonId: $dungeonInfo['dungeon_id'] ?? 0,
                    seasonBest: $dungeonInfo['season_best'],
                    weeklyBest: $dungeonInfo['weekly_best']
                );
            }

            $characterDataList[] = new CharacterData(
                name: $characterName,
                mythicPlusScore: $characterInfo['mythic_plus_score'] ?? 0,
                dungeons: $dungeonRuns,
                classEn: $configCharacter->classEn,
                class: $configCharacter->class
            );
        }

        // Trier par score décroissant
        usort($characterDataList, function (CharacterData $a, CharacterData $b) {
            return $b->mythicPlusScore <=> $a->mythicPlusScore;
        });

        return $characterDataList;
    }

    public function getLastUpdateTime(): ?\DateTimeInterface
    {
        $dataFile = $this->projectDir . '/var/character_data.json';
        
        if (!file_exists($dataFile)) {
            return null;
        }

        $content = file_get_contents($dataFile);
        if ($content === false) {
            return null;
        }

        $data = json_decode($content, true);
        if (!is_array($data) || !isset($data['last_update'])) {
            return null;
        }

        try {
            return new \DateTimeImmutable($data['last_update']);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * @return array<\App\DTO\Character>
     */
    public function getConfiguredCharacters(): array
    {
        return $this->configurationService->getCharacters();
    }

    /**
     * @return array<string, mixed>
     */
    public function getAggregatedStats(): array
    {
        $characterDataList = $this->getStoredCharacterData();
        
        $totalCharacters = count($characterDataList);
        $totalScore = 0;
        $dungeonStats = [];

        foreach ($characterDataList as $characterData) {
            $totalScore += $characterData->mythicPlusScore;

            foreach ($characterData->dungeons as $dungeonRun) {
                $dungeonId = $dungeonRun->dungeonId;
                
                if (!isset($dungeonStats[$dungeonId])) {
                    $dungeonStats[$dungeonId] = [
                        'total_level' => 0,
                        'count' => 0,
                        'max_level' => 0
                    ];
                }

                if ($dungeonRun->seasonBest !== null && $dungeonRun->seasonBest > 0) {
                    $dungeonStats[$dungeonId]['total_level'] += $dungeonRun->seasonBest;
                    $dungeonStats[$dungeonId]['count']++;
                    $dungeonStats[$dungeonId]['max_level'] = max(
                        $dungeonStats[$dungeonId]['max_level'], 
                        $dungeonRun->seasonBest
                    );
                }
            }
        }

        return [
            'total_characters' => $totalCharacters,
            'average_score' => $totalCharacters > 0 ? round($totalScore / $totalCharacters, 2) : 0,
            'dungeon_statistics' => $dungeonStats
        ];
    }
}
