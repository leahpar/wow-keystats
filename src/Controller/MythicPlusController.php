<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\ConfigurationService;
use App\Service\MythicPlusUpdaterService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MythicPlusController extends AbstractController
{
    public function __construct(
        private MythicPlusUpdaterService $updaterService,
        private ConfigurationService $configurationService
    ) {
    }

    #[Route('/', name: 'mythic_plus_index')]
    public function index(): Response
    {
        try {
            // Lecture des données stockées uniquement (pas de mise à jour)
            $characterDataList = $this->updaterService->getStoredCharacterData();
            $dungeons = $this->configurationService->getDungeons();
            $seasonInfo = $this->configurationService->getSeasonInfo();
            $lastUpdate = $this->updaterService->getLastUpdateTime();
            $stats = $this->updaterService->getAggregatedStats();

            return $this->render('mythic_plus/index.html.twig', [
                'characters' => $characterDataList,
                'dungeons' => $dungeons,
                'season_info' => $seasonInfo,
                'last_update' => $lastUpdate,
                'stats' => $stats
            ]);
        } catch (\Exception $e) {
            return $this->render('mythic_plus/error.html.twig', [
                'error_message' => 'Impossible de charger les données stockées: ' . $e->getMessage()
            ]);
        }
    }
}