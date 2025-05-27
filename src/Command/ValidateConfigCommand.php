<?php

namespace App\Command;

use App\Service\ConfigurationService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:mythic-plus:validate-config',
    description: 'Validation des fichiers de configuration'
)]
class ValidateConfigCommand extends Command
{
    public function __construct(
        private readonly ConfigurationService $configService
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $io->title('Validation de la configuration');

            $io->section('Informations de saison');
            $seasonInfo = $this->configService->getSeasonInfo();
            $io->table(['Propriété', 'Valeur'], [
                ['ID Saison', $seasonInfo->id],
                ['Nom Saison', $seasonInfo->name],
            ]);

            $io->section('Donjons configurés');
            $dungeons = $this->configService->getDungeons();
            $dungeonRows = [];
            foreach ($dungeons as $dungeon) {
                $dungeonRows[] = [$dungeon->id, $dungeon->name, $dungeon->shortName];
            }
            $io->table(['ID', 'Nom', 'Nom court'], $dungeonRows);

            $io->section('Personnages configurés');
            $characters = $this->configService->getCharacters();
            $characterRows = [];
            foreach ($characters as $character) {
                $characterRows[] = [
                    $character->name,
                    $character->class,
                    $character->realm,
                    $character->region,
                    $character->getRealmSlug(),
                ];
            }
            $io->table(['Nom', 'Classe', 'Serveur', 'Région', 'Slug Serveur'], $characterRows);

            $io->success(sprintf(
                'Configuration valide ! %d personnages et %d donjons configurés.',
                count($characters),
                count($dungeons)
            ));
            
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Erreur lors de la validation: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}