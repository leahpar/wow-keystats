<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\Character;
use App\DTO\CharacterData;
use App\DTO\Dungeon;
use App\DTO\DungeonRun;

class DataProcessorService
{
    public function __construct(
        private BlizzardApiService $blizzardApiService
    ) {
    }

    /**
     * @param array<Character> $characters
     * @param array<Dungeon> $dungeons
     * @param int $seasonId
     * @return array<CharacterData>
     */
    public function fetchCharacterData(array $characters, array $dungeons, int $seasonId): array
    {
        $characterDataList = [];

        foreach ($characters as $character) {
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
            $seasonData = $this->blizzardApiService->getCharacterSeasonData($character, $seasonId);
            if ($seasonData === null) {
                return null;
            }

            $dungeonRuns = $this->processDungeonData($seasonData, $dungeons);

            return new CharacterData(
                name: $character->name,
                mythicPlusScore: (int) ($seasonData['mythic_rating']['rating'] ?? 0),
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
     * @param array<Dungeon> $dungeons
     * @return array<DungeonRun>
     */
    private function processDungeonData(?array $seasonData, array $dungeons): array
    {
        $dungeonRuns = [];

        if ($seasonData === null) {
            return $dungeonRuns;
        }

        $seasonBests = $seasonData['best_runs'] ?? [];
        $weeklyBests = $seasonData['recent_runs'] ?? [];

        foreach ($dungeons as $dungeon) {
            $seasonBest = $this->findBestKeyLevel($seasonBests, $dungeon->name);
            $weeklyBest = $this->findWeeklyBestKeyLevel($weeklyBests, $dungeon->name);

            // Ne stocker que les donjons avec au moins un run valide
            if ($seasonBest > 0 || $weeklyBest > 0) {
                $dungeonRuns[] = new DungeonRun(
                    dungeonId: $dungeon->id,
                    seasonBest: $seasonBest > 0 ? $seasonBest : null,
                    weeklyBest: $weeklyBest > 0 ? $weeklyBest : null
                );
            }
        }

        return $dungeonRuns;
    }

    /**
     * @param array<array<string, mixed>> $runs
     * @param string $dungeonName
     */
    private function findBestKeyLevel(array $runs, string $dungeonName): int
    {
        $bestLevel = 0;

        foreach ($runs as $run) {
            if (($run['dungeon']['name'] ?? '') === $dungeonName) {
                $level = $run['keystone_level'] ?? 0;
                if ($level > $bestLevel) {
                    $bestLevel = $level;
                }
            }
        }

        return $bestLevel;
    }

    /**
     * @param array<array<string, mixed>> $runs
     * @param string $dungeonName
     */
    private function findWeeklyBestKeyLevel(array $runs, string $dungeonName): int
    {
        $bestLevel = 0;
        $currentWeekStart = $this->getCurrentWeekStart();

        foreach ($runs as $run) {
            if (($run['dungeon']['name'] ?? '') === $dungeonName) {
                $runTimestamp = strtotime($run['completed_timestamp'] ?? '');
                if ($runTimestamp >= $currentWeekStart) {
                    $level = $run['keystone_level'] ?? 0;
                    if ($level > $bestLevel) {
                        $bestLevel = $level;
                    }
                }
            }
        }

        return $bestLevel;
    }

    private function getCurrentWeekStart(): int
    {
        $now = time();
        $dayOfWeek = (int) date('w', $now);
        $tuesdayOffset = ($dayOfWeek >= 2) ? $dayOfWeek - 2 : $dayOfWeek + 5;
        $tuesdayStart = strtotime('today', $now) - ($tuesdayOffset * 24 * 60 * 60);
        
        return $tuesdayStart;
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