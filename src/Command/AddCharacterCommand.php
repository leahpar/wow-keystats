<?php

namespace App\Command;

use App\Service\BlizzardApiService;
use App\Service\ConfigurationService;
use App\DTO\Character;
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
        private readonly BlizzardApiService $apiService,
        private readonly ConfigurationService $configService
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('name', InputArgument::REQUIRED, 'Nom du personnage')
            ->addArgument('realm', InputArgument::REQUIRED, 'Serveur du personnage')
            ->addOption('region', 'r', InputOption::VALUE_OPTIONAL, 'Région (eu, us, kr, tw)', 'eu')
            ->addOption('class', 'c', InputOption::VALUE_OPTIONAL, 'Classe du personnage (optionnel)')
            ->addOption('verify', null, InputOption::VALUE_NONE, 'Vérifier l\'existence du personnage via l\'API')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $name = $input->getArgument('name');
        $realm = $input->getArgument('realm');
        $region = $input->getOption('region');
        $class = $input->getOption('class');
        $verify = $input->getOption('verify');

        try {
            $io->title("Ajout du personnage {$name}");

            // Vérification via l'API si demandée
            if ($verify) {
                $io->section('Vérification via l\'API Blizzard');
                $characterData = $this->apiService->getCharacterProfileByName($name, $realm, $region);
                
                if (!$characterData) {
                    $io->error("Personnage {$name}-{$realm} introuvable sur l'API Blizzard");
                    return Command::FAILURE;
                }

                $io->success("Personnage trouvé sur l'API !");
                $io->text("Classe détectée: {$characterData['character_class']['name']}");
                
                // Utiliser la classe détectée si pas fournie
                if (!$class) {
                    $class = $characterData['character_class']['name'];
                }
            }

            // Demander la classe si pas fournie et pas vérifiée
            if (!$class) {
                $class = $io->ask('Classe du personnage', 'Inconnu');
            }

            // Créer l'objet Character
            $character = new Character(
                name: $name,
                realm: $realm,
                region: $region,
                class: $class
            );

            $io->section('Informations du personnage');
            $io->table(['Propriété', 'Valeur'], [
                ['Nom', $character->name],
                ['Serveur', $character->realm],
                ['Région', $character->region],
                ['Classe', $character->class],
                ['Slug serveur', $character->getRealmSlug()],
            ]);

            // Vérifier si le personnage existe déjà
            $existingCharacters = $this->configService->getCharacters();
            foreach ($existingCharacters as $existing) {
                if ($existing->name === $character->name && 
                    $existing->realm === $character->realm && 
                    $existing->region === $character->region) {
                    $io->warning("Le personnage {$name}-{$realm} ({$region}) existe déjà dans la configuration");
                    return Command::SUCCESS;
                }
            }

            // Confirmer l'ajout
            if (!$io->confirm('Ajouter ce personnage à la configuration ?', true)) {
                $io->text('Ajout annulé');
                return Command::SUCCESS;
            }

            // Ajouter le personnage
            $this->configService->addCharacter($character);
            $io->success("Personnage {$name}-{$realm} ajouté avec succès !");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Erreur lors de l\'ajout du personnage: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}