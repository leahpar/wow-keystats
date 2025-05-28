<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\MythicPlusUpdaterService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:mythic-plus:update',
    description: 'Met à jour les données Mythic+ depuis l\'API Blizzard'
)]
class UpdateMythicPlusDataCommand extends Command
{
    public function __construct(
        private MythicPlusUpdaterService $updaterService
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Mise à jour des données Mythic+');

        try {
            $characterDataList = $this->updaterService->updateAllCharacters();
            
            $io->success(sprintf(
                'Données mises à jour avec succès pour %d personnage(s)',
                count($characterDataList)
            ));

            if (count($characterDataList) > 0) {
                $io->section('Résumé des données récupérées');
                
                foreach ($characterDataList as $characterData) {
                    $io->text(sprintf(
                        '- %s: Score M+ %d, %d donjons avec des données',
                        $characterData->name,
                        $characterData->mythicPlusScore,
                        count(array_filter($characterData->dungeons, fn($run) => $run->seasonBest !== null))
                    ));
                }

                $stats = $this->updaterService->getAggregatedStats();
                $io->section('Statistiques agrégées');
                $io->text(sprintf('Score moyen: %.2f', $stats['average_score']));
                $io->text(sprintf('Nombre total de personnages: %d', $stats['total_characters']));
            }

        } catch (\Exception $e) {
            $io->error('Erreur lors de la mise à jour: ' . $e->getMessage());
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
