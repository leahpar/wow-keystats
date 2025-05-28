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

            // Récupérer les données du personnage via l'API
            $io->section('Récupération des données via l\'API Blizzard');
            $characterData = $this->apiService->getCharacterProfileByName($name, $realm, $region);
            
            if (!$characterData) {
                $io->error("Personnage {$name}-{$realm} introuvable sur l'API Blizzard");
                return Command::FAILURE;
            }

            $io->success("Personnage trouvé sur l'API !");
            
            // Utiliser le nom et serveur corrects récupérés de l'API (avec la bonne casse)
            if (isset($characterData['name'])) {
                $name = $characterData['name'];
                $io->text("Nom correct récupéré: {$name}");
            }
            
            if (isset($characterData['realm']['name'])) {
                $realm = $characterData['realm']['name'];
                $io->text("Serveur correct récupéré: {$realm}");
            }
            
            // Récupérer la classe en français et anglais
            $classEn = null;
            if (!$class && isset($characterData['character_class']['name'])) {
                $class = $characterData['character_class']['name'];
                $io->text("Classe détectée: {$class}");
            } elseif (!$class) {
                $class = 'Inconnu';
                $io->warning('Classe non détectée par l\'API');
            }
            
            // Récupérer la classe en anglais depuis l'API
            if (isset($characterData['character_class']['key']['href'])) {
                // Extraire l'identifiant de classe depuis l'URL
                $classUrl = $characterData['character_class']['key']['href'];
                if (preg_match('/playable-class\/(\d+)/', $classUrl, $matches)) {
                    $classId = $matches[1];
                    $classEn = $this->getClassEnglishName($classId);
                    if ($classEn) {
                        $io->text("Classe en anglais: {$classEn}");
                    }
                }
            }

            // Créer l'objet Character
            $character = new Character(
                name: $name,
                realm: $realm,
                region: $region,
                class: $class,
                classEn: $classEn
            );

            $io->section('Informations du personnage');
            $io->table(['Propriété', 'Valeur'], [
                ['Nom', $character->name],
                ['Serveur', $character->realm],
                ['Région', $character->region],
                ['Classe', $character->class],
                ['Classe (EN)', $character->classEn ?? 'N/A'],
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

    private function getClassEnglishName(string $classId): ?string
    {
        $classMap = [
            '1' => 'warrior',
            '2' => 'paladin',
            '3' => 'hunter',
            '4' => 'rogue',
            '5' => 'priest',
            '6' => 'death-knight',
            '7' => 'shaman',
            '8' => 'mage',
            '9' => 'warlock',
            '10' => 'monk',
            '11' => 'druid',
            '12' => 'demon-hunter',
            '13' => 'evoker'
        ];

        return $classMap[$classId] ?? null;
    }
}