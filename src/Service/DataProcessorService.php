<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\Character;
use App\DTO\CharacterData;
use App\DTO\Dungeon;
use App\DTO\DungeonRun;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class DataProcessorService
{
    public function __construct(
        private ApiServiceInterface $apiService,
        #[Autowire('%env(bool:SHOW_WEEKLY_KEYS)%')]
        private bool $showWeeklyKeys = false
    ) {
    }

    /**
     * @param array<Character> $characters
     * @param array<Dungeon> $dungeons
     * @param int $seasonId
     * @param callable|null $progressCallback
     * @return array<CharacterData>
     */
    public function fetchCharacterData(array $characters, array $dungeons, int $seasonId, ?callable $progressCallback = null): array
    {
        $characterDataList = [];
        $totalCharacters = count($characters);
        $currentIndex = 0;

        foreach ($characters as $character) {
            $currentIndex++;
            
            if ($progressCallback !== null) {
                $progressCallback($character->name, $currentIndex, $totalCharacters);
            }
            
            $characterData = $this->fetchSingleCharacterData($character, $dungeons, $seasonId);
            if ($characterData !== null) {
                $characterDataList[] = $characterData;
            }
        }

        return $characterDataList;
    }

    /**
     * @param array<Dungeon> $dungeons
     */
    private function fetchSingleCharacterData(Character $character, array $dungeons, int $seasonId): ?CharacterData
    {
        try {
            $seasonData = $this->apiService->getCharacterSeasonData($character, $seasonId);
            if ($seasonData === null) {
                return null;
            }

            $weeklyData = $this->showWeeklyKeys ? $this->apiService->getCharacterWeeklyData($character) : null;

            $dungeonRuns = $this->processDungeonData($seasonData, $weeklyData, $dungeons);
            
            $mythicPlusScore = (int) ($seasonData['mythic_rating']['rating'] ?? 0);
            
            // Filtrer les personnages avec un score de 0
            if ($mythicPlusScore === 0) {
                return null;
            }

            return new CharacterData(
                name: $character->name,
                mythicPlusScore: $mythicPlusScore,
                dungeons: $dungeonRuns,
                classEn: $character->classEn,
                class: $character->class
            );
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * @param array<string, mixed>|null $seasonData
     * @param array<string, mixed>|null $weeklyData
     * @param array<Dungeon> $dungeons
     * @return array<DungeonRun>
     */
    private function processDungeonData(?array $seasonData, ?array $weeklyData, array $dungeons): array
    {
        $dungeonRuns = [];

        if ($seasonData === null) {
            return $dungeonRuns;
        }

        $seasonBests = $seasonData['best_runs'] ?? [];
        $weeklyBests = $this->showWeeklyKeys && $weeklyData ? ($weeklyData['current_period']['best_runs'] ?? []) : [];

        foreach ($dungeons as $dungeon) {
            $seasonBest = $this->findBestKeyLevel($seasonBests, $dungeon->shortName);
            $weeklyBest = $this->showWeeklyKeys ? $this->findBestKeyLevel($weeklyBests, $dungeon->shortName) : 0;

            // Ne stocker que les donjons avec au moins un run valide
            if ($seasonBest > 0 || $weeklyBest > 0) {
                $dungeonRuns[] = new DungeonRun(
                    dungeonId: $dungeon->id,
                    seasonBest: $seasonBest > 0 ? $seasonBest : null,
                    weeklyBest: $this->showWeeklyKeys && $weeklyBest > 0 ? $weeklyBest : null
                );
            }
        }

        return $dungeonRuns;
    }

    /**
     * @param array<array<string, mixed>> $runs
     * @param string $dungeonShortName
     */
    private function findBestKeyLevel(array $runs, string $dungeonShortName): int
    {
        $bestLevel = 0;

        foreach ($runs as $run) {
            if (($run['dungeon']['short_name'] ?? '') === $dungeonShortName) {
                $level = $run['keystone_level'] ?? 0;
                if ($level > $bestLevel) {
                    $bestLevel = $level;
                }
            }
        }

        return $bestLevel;
    }


    /**
     * @param array<CharacterData> $characterDataList
     * @return array<string, mixed>
     */
    public function aggregateData(array $characterDataList): array
    {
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
