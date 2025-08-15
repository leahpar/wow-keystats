<?php

namespace App\Command;

use App\Service\ApiServiceInterface;
use App\Service\BlizzardApiService;
use App\Service\ConfigurationService;
use App\Service\RaiderIoApiService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:mythic-plus:dungeons',
    description: 'Récupération des donjons de la saison actuelle'
)]
class DungeonsCommand extends Command
{
    public function __construct(
        private readonly ApiServiceInterface $apiService,
        private readonly ConfigurationService $configService
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $io->title('Récupération des donjons Mythique+');

            $seasonInfo = $this->configService->getSeasonInfo();
            $io->text("Saison actuelle: {$seasonInfo->name} (ID: {$seasonInfo->id})");

            $io->section('Récupération depuis l\'API Blizzard');
            $dungeons = $this->apiService->getAllDungeons();

            if (empty($dungeons)) {
                $io->warning('Aucun donjon trouvé');
                return Command::SUCCESS;
            }

            $io->section('Donjons trouvés');
            $dungeonRows = [];
            foreach ($dungeons as $dungeon) {
                $dungeonRows[] = [$dungeon->id, $dungeon->name, $dungeon->shortName];
            }
            $io->table(['ID', 'Nom', 'Nom court'], $dungeonRows);

            $io->section('Sauvegarde');
            $this->configService->saveDungeons($dungeons);
            $io->success(sprintf(
                '%d donjons sauvegardés dans var/dungeons.json',
                count($dungeons)
            ));

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Erreur lors de la récupération des donjons: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
