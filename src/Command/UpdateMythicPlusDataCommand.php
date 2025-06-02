<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\MythicPlusUpdaterService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Helper\ProgressBar;

#[AsCommand(
    name: 'app:mythic-plus:update',
    description: 'Met à jour les données Mythic+ depuis l\'API Blizzard'
)]
class UpdateMythicPlusDataCommand extends Command
{
    public function __construct(
        private MythicPlusUpdaterService $updaterService,
        private GenerateStaticCommand $generateStaticCommand,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument(
            'character',
            InputArgument::OPTIONAL,
            'Nom du personnage à mettre à jour (optionnel, si non spécifié, tous les personnages seront mis à jour)'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $characterName = $input->getArgument('character');

        if ($characterName) {
            $io->title(sprintf('Mise à jour des données Mythic+ pour %s', $characterName));
        } else {
            $io->title('Mise à jour des données Mythic+');
        }

        try {
            if ($characterName) {
                $characterData = $this->updaterService->updateSingleCharacter($characterName);
                
                if ($characterData === null) {
                    $io->error(sprintf('Personnage "%s" non trouvé dans la configuration', $characterName));
                    return Command::FAILURE;
                }

                $io->success(sprintf('Données mises à jour avec succès pour %s', $characterData->name));
                
                $io->section('Résumé des données récupérées');
                $io->text(sprintf(
                    '- %s: Score M+ %d, %d donjons avec des données',
                    $characterData->name,
                    $characterData->mythicPlusScore,
                    count(array_filter($characterData->dungeons, fn($run) => $run->seasonBest !== null))
                ));
                
            } else {
                // Récupérer le nombre total de personnages pour la barre de progression
                $characters = $this->updaterService->getConfiguredCharacters();
                $totalCharacters = count($characters);
                
                $progressBar = new ProgressBar($output, $totalCharacters);
                $progressBar->setFormat('debug');
                $progressBar->setMessage('Initialisation...', 'status');
                $progressBar->start();
                
                $characterDataList = $this->updaterService->updateAllCharacters(
                    function(string $characterName, int $current, int $total) use ($progressBar) {
                        $progressBar->setMessage(sprintf('Mise à jour de %s (%d/%d)', $characterName, $current, $total), 'status');
                        $progressBar->setProgress($current - 1);
                    }
                );
                
                $progressBar->setMessage('Terminé', 'status');
                $progressBar->finish();
                $output->writeln('');
                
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
            }

        } catch (\Exception $e) {
            $io->error('Erreur lors de la mise à jour: ' . $e->getMessage());
            return Command::FAILURE;
        }

        try {
            // Génération de la version statique après la mise à jour
            $io->section('Génération de la version statique');
            $this->generateStaticCommand->run(new ArrayInput([
                'route' => '/',
                'filename' => 'index.html'
            ]), $output);
            $io->success('Version statique générée avec succès.');
        }
        catch (\Exception $e) {
            $io->error('Erreur lors de la génération de la version statique: ' . $e->getMessage());
            return Command::FAILURE;
        }


        return Command::SUCCESS;
    }
}
