<?php

namespace App\Service;

use App\DTO\Character;
use App\DTO\Dungeon;
use App\DTO\SeasonInfo;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class ConfigurationService
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir
    ) {
    }

    /**
     * @return Character[]
     */
    public function getCharacters(): array
    {
        $filePath = $this->projectDir . '/var/config.json';
        
        if (!file_exists($filePath)) {
            throw new \RuntimeException('Fichier de configuration des personnages introuvable: ' . $filePath);
        }

        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new \RuntimeException('Impossible de lire le fichier de configuration: ' . $filePath);
        }

        $data = json_decode($content, true);
        if (!is_array($data) || !isset($data['characters'])) {
            throw new \RuntimeException('Format de fichier de configuration invalide');
        }

        $characters = [];
        foreach ($data['characters'] as $characterData) {
            $characters[] = new Character(
                $characterData['name'],
                $characterData['realm'],
                $characterData['region'],
                $characterData['class']
            );
        }

        return $characters;
    }

    /**
     * @return Dungeon[]
     */
    public function getDungeons(): array
    {
        $filePath = $this->projectDir . '/var/dungeons.json';
        
        if (!file_exists($filePath)) {
            throw new \RuntimeException('Fichier de configuration des donjons introuvable: ' . $filePath);
        }

        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new \RuntimeException('Impossible de lire le fichier des donjons: ' . $filePath);
        }

        $data = json_decode($content, true);
        if (!is_array($data) || !isset($data['dungeons'])) {
            throw new \RuntimeException('Format de fichier des donjons invalide');
        }

        $dungeons = [];
        foreach ($data['dungeons'] as $dungeonData) {
            $dungeons[] = new Dungeon(
                $dungeonData['id'],
                $dungeonData['name'],
                $dungeonData['short_name']
            );
        }

        return $dungeons;
    }

    public function getSeasonInfo(): SeasonInfo
    {
        $filePath = $this->projectDir . '/var/dungeons.json';
        
        if (!file_exists($filePath)) {
            throw new \RuntimeException('Fichier de configuration des donjons introuvable: ' . $filePath);
        }

        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new \RuntimeException('Impossible de lire le fichier des donjons: ' . $filePath);
        }

        $data = json_decode($content, true);
        if (!is_array($data) || !isset($data['season_info'])) {
            throw new \RuntimeException('Informations de saison introuvables');
        }

        return new SeasonInfo(
            $data['season_info']['id'],
            $data['season_info']['name']
        );
    }
}