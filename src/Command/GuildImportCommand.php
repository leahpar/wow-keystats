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
    name: 'app:mythic-plus:guild-import',
    description: 'Importe les membres d\'une guilde dans la configuration'
)]
class GuildImportCommand extends Command
{
    public function __construct(
        private readonly CharacterManagementService $characterManagementService
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('guild-name', InputArgument::OPTIONAL, 'Nom de la guilde')
            ->addArgument('realm', InputArgument::OPTIONAL, 'Serveur de la guilde')
            ->addOption('region', 'r', InputOption::VALUE_OPTIONAL, 'Région (eu, us, kr, tw)', 'eu')
            ->addOption('min-level', 'm', InputOption::VALUE_OPTIONAL, 'Niveau minimum des personnages à importer (forcé à 80)', 80)
            ->addOption('dry-run', 'd', InputOption::VALUE_NONE, 'Simulation sans modification des fichiers')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $guildName = $input->getArgument('guild-name');
        $realm = $input->getArgument('realm');
        $region = $input->getOption('region');
        $minLevel = (int) $input->getOption('min-level');
        $dryRun = $input->getOption('dry-run');

        // Demander le nom de la guilde si non fourni
        if (!$guildName) {
            $guildName = $io->ask('Nom de la guilde', 'Renouveau');
            if (!$guildName) {
                $io->error('Le nom de la guilde est requis');
                return Command::FAILURE;
            }
        }

        // Demander le serveur si non fourni
        if (!$realm) {
            $realm = $io->ask('Serveur de la guilde', 'Varimathras');
            if (!$realm) {
                $io->error('Le serveur de la guilde est requis');
                return Command::FAILURE;
            }
        }

        try {
            $io->title("Import des membres de la guilde {$guildName}");

            if ($dryRun) {
                $io->note('Mode simulation activé - aucune modification ne sera effectuée');
            }

            // Récupérer les membres de la guilde
            $io->section('Récupération des membres via l\'API Blizzard');
            $guildResult = $this->characterManagementService->getGuildMembers($guildName, $realm, $region);
            
            if (!$guildResult['success']) {
                $io->error($guildResult['error']);
                return Command::FAILURE;
            }

            $io->success("Guilde trouvée: {$guildResult['guild_name']}-{$guildResult['guild_realm']}");
            $io->text("Nombre de membres: " . count($guildResult['members']));

            // Filtrer par niveau exact 80
            $filteredMembers = array_filter($guildResult['members'], fn($member) => $member['level'] === 80);
            $io->text("Membres niveau 80: " . count($filteredMembers));

            if (empty($filteredMembers)) {
                $io->warning("Aucun membre de niveau 80 trouvé");
                return Command::SUCCESS;
            }

            // Afficher un aperçu des membres
            $io->section('Aperçu des membres à importer');
            $memberTable = [];
            foreach (array_slice($filteredMembers, 0, 10) as $member) {
                $memberTable[] = [
                    $member['name'],
                    $member['realm'],
                    $member['level'],
                    $member['class']
                ];
            }
            
            if (count($filteredMembers) > 10) {
                $memberTable[] = ['...', '...', '...', '...'];
                $memberTable[] = ['Total', '', count($filteredMembers), 'membres'];
            }

            $io->table(['Nom', 'Serveur', 'Niveau', 'Classe'], $memberTable);

            // Confirmer l'import
            if (!$dryRun && !$io->confirm("Importer ces " . count($filteredMembers) . " membres de niveau 80 ?", true)) {
                $io->text('Import annulé');
                return Command::SUCCESS;
            }

            if ($dryRun) {
                $io->info("En mode simulation, " . count($filteredMembers) . " membres de niveau 80 seraient importés");
                return Command::SUCCESS;
            }

            // Procéder à l'import
            $io->section('Import en cours...');
            $progressBar = $io->createProgressBar(count($filteredMembers));
            $progressBar->start();

            $result = $this->characterManagementService->importGuildMembers($guildName, $realm, $region, 80);
            
            $progressBar->finish();
            $io->newLine(2);

            if (!$result['success']) {
                $io->error('Erreur lors de l\'import: ' . ($result['error'] ?? 'Erreur inconnue'));
                return Command::FAILURE;
            }

            // Afficher le résumé
            $io->section('Résumé de l\'import');
            $summary = $result['summary'];
            
            $io->table(['Statistique', 'Nombre'], [
                ['Membres dans la guilde', $summary['total_members']],
                ['Personnages ajoutés', $summary['added_count']],
                ['Personnages ignorés', $summary['skipped_count']],
                ['Erreurs', $summary['error_count']]
            ]);

            // Afficher les personnages ajoutés
            if (!empty($result['added'])) {
                $io->section('Personnages ajoutés avec succès');
                $addedTable = [];
                foreach ($result['added'] as $character) {
                    $addedTable[] = [
                        $character->name,
                        $character->realm,
                        $character->class
                    ];
                }
                $io->table(['Nom', 'Serveur', 'Classe'], $addedTable);
            }

            // Afficher les personnages ignorés
            if (!empty($result['skipped'])) {
                $io->section('Personnages ignorés');
                foreach ($result['skipped'] as $skipped) {
                    $io->text("• {$skipped}");
                }
            }

            // Afficher les erreurs
            if (!empty($result['errors'])) {
                $io->section('Erreurs rencontrées');
                foreach ($result['errors'] as $error) {
                    $io->text("• {$error}");
                }
            }

            $io->success("Import terminé ! {$summary['added_count']} personnages ajoutés.");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Erreur lors de l\'import de la guilde: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
