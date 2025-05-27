<?php

namespace App\Command;

use App\Service\BlizzardAuthService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:mythic-plus:test-api',
    description: 'Test de connexion à l\'API Blizzard'
)]
class TestApiCommand extends Command
{
    public function __construct(
        private readonly BlizzardAuthService $authService
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $io->title('Test de connexion API Blizzard');

            $io->section('Authentification OAuth');
            $token = $this->authService->getAccessToken();
            $io->success('Token d\'accès obtenu avec succès');
            $io->text('Token: ' . substr($token, 0, 20) . '...');

            $io->section('Configuration');
            $io->text('Base URL: ' . $this->authService->getApiBaseUrl());

            $io->success('Connexion API fonctionnelle !');
            
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Erreur lors du test de l\'API: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}