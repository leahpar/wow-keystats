<?php

namespace App\Command;

use App\Service\CharacterManagementService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:mythic-plus:character',
    description: 'Ajoute un personnage à suivre'
)]
class AddCharacterCommand extends Command
{
    public function __construct(
        private readonly CharacterManagementService $characterManagementService
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('name', InputArgument::OPTIONAL, 'Nom du personnage')
            ->addArgument('realm', InputArgument::OPTIONAL, 'Serveur du personnage')
            ->addOption('region', 'r', InputOption::VALUE_OPTIONAL, 'Région (eu, us, kr, tw)', 'eu')
            ->addOption('class', 'c', InputOption::VALUE_OPTIONAL, 'Classe du personnage (optionnel)')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $name = $input->getArgument('name');
        $realm = $input->getArgument('realm');
        $region = $input->getOption('region');
        $class = $input->getOption('class');

        // Demander le nom si non fourni
        if (!$name) {
            $name = $io->ask('Nom du personnage');
            if (!$name) {
                $io->error('Le nom du personnage est requis');
                return Command::FAILURE;
            }
        }

        // Demander le serveur si non fourni
        if (!$realm) {
            $realm = $io->ask('Serveur du personnage');
            if (!$realm) {
                $io->error('Le serveur du personnage est requis');
                return Command::FAILURE;
            }
        }

        try {
            $io->title("Ajout du personnage {$name}");

            // Utiliser le service de gestion des personnages pour validation
            $result = $this->characterManagementService->addCharacter($name, $realm, $region, $class);
            
            if (!$result['success']) {
                if (isset($result['character'])) {
                    // Le personnage existe déjà, afficher ses informations
                    $character = $result['character'];
                    $io->section('Informations du personnage existant');
                    $io->table(['Propriété', 'Valeur'], [
                        ['Nom', $character->name],
                        ['Serveur', $character->realm],
                        ['Région', $character->region],
                        ['Classe', $character->class],
                        ['Classe (EN)', $character->classEn ?? 'N/A'],
                        ['Slug serveur', $character->getRealmSlug()],
                    ]);
                }
                $io->warning($result['error']);
                return Command::SUCCESS;
            }

            $character = $result['character'];
            
            $io->section('Informations du personnage');
            $io->table(['Propriété', 'Valeur'], [
                ['Nom', $character->name],
                ['Serveur', $character->realm],
                ['Région', $character->region],
                ['Classe', $character->class],
                ['Classe (EN)', $character->classEn ?? 'N/A'],
                ['Slug serveur', $character->getRealmSlug()],
            ]);

            $io->success($result['message']);

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Erreur lors de l\'ajout du personnage: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}