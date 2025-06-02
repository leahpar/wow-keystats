<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\HttpKernel\TerminableInterface;

#[AsCommand(
    name: 'app:mythic-plus:generate-static',
    description: 'Génère une version statique via le kernel interne'
)]
class GenerateStaticCommand extends Command
{
    public function __construct(
        private KernelInterface $kernel,
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('route', InputArgument::REQUIRED, 'Route à convertir')
            ->addArgument('filename', InputArgument::OPTIONAL, 'Nom du fichier', 'index.html')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $route = $input->getArgument('route');
        $filename = $input->getArgument('filename');

        try {
            // Création d'une requête simulée
            $request = Request::create($route, 'GET');
            
            // Désactiver la Symfony Web Debug Toolbar
            $request->headers->set('X-Requested-With', 'XMLHttpRequest');

            // Traitement via le kernel
            $response = $this->kernel->handle($request);

            // Récupération du contenu
            $htmlContent = $response->getContent();

            // Nettoyage éventuel des ressources
            if ($this->kernel instanceof TerminableInterface) {
                $this->kernel->terminate($request, $response);
            }

            // Sauvegarde
            $publicDir = $this->projectDir . '/public';
            $outputPath = $publicDir . '/' . $filename;

            file_put_contents($outputPath, $htmlContent);

            $io->success("Fichier généré : $outputPath");

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $io->error("Erreur : " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
