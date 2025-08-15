<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\ConfigurationService;
use App\Service\MythicPlusUpdaterService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MythicPlusController extends AbstractController
{
    public function __construct(
        private readonly MythicPlusUpdaterService $updaterService,
        private readonly ConfigurationService     $configurationService,
        #[Autowire('%env(bool:SHOW_WEEKLY_KEYS)%')]
        private readonly bool $showWeeklyKeys = false
    ) {
    }

    #[Route('/', name: 'mythic_plus_index')]
    public function index(): Response
    {
        try {
            // Lecture des données stockées uniquement (pas de mise à jour)
            $characterDataList = $this->updaterService->getStoredCharacterData();
            $allDungeons = $this->configurationService->getDungeons();
            $seasonInfo = $this->configurationService->getSeasonInfo();
            $lastUpdate = $this->updaterService->getLastUpdateTime();
            
            // Filtrer les donjons qui ont au moins une clé
            $dungeons = $this->filterDungeonsWithKeys($allDungeons, $characterDataList);
            
            // Calcul de stats simples sans appel API
            $stats = $this->calculateSimpleStats($characterDataList);

            return $this->render('mythic_plus/index.html.twig', [
                'characters' => $characterDataList,
                'dungeons' => $dungeons,
                'season_info' => $seasonInfo,
                'last_update' => $lastUpdate,
                'stats' => $stats,
                'show_weekly_keys' => $this->showWeeklyKeys
            ]);
        } catch (\Exception $e) {
            return $this->render('mythic_plus/error.html.twig', [
                'error_message' => 'Impossible de charger les données stockées: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * @param array<\App\DTO\Dungeon> $dungeons
     * @param array<\App\DTO\CharacterData> $characterDataList
     * @return array<\App\DTO\Dungeon>
     */
    private function filterDungeonsWithKeys(array $dungeons, array $characterDataList): array
    {
        $filteredDungeons = [];
        
        foreach ($dungeons as $dungeon) {
            $hasKey = false;
            
            // Vérifier si au moins un personnage a une clé pour ce donjon
            foreach ($characterDataList as $characterData) {
                foreach ($characterData->dungeons as $dungeonRun) {
                    if ($dungeonRun->dungeonId === $dungeon->id && 
                        ($dungeonRun->seasonBest > 0 || ($this->showWeeklyKeys && $dungeonRun->weeklyBest > 0))) {
                        $hasKey = true;
                        break 2;
                    }
                }
            }
            
            if ($hasKey) {
                $filteredDungeons[] = $dungeon;
            }
        }
        
        return $filteredDungeons;
    }

    /**
     * @param array<\App\DTO\CharacterData> $characterDataList
     * @return array<string, mixed>
     */
    private function calculateSimpleStats(array $characterDataList): array
    {
        $totalCharacters = count($characterDataList);
        $totalScore = 0;

        foreach ($characterDataList as $characterData) {
            $totalScore += $characterData->mythicPlusScore;
        }

        return [
            'total_characters' => $totalCharacters,
            'average_score' => $totalCharacters > 0 ? round($totalScore / $totalCharacters, 2) : 0,
        ];
    }
}
