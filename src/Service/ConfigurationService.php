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

    /**
     * @param Dungeon[] $dungeons
     */
    public function saveDungeons(array $dungeons): void
    {
        $filePath = $this->projectDir . '/var/dungeons.json';
        
        // Récupérer les infos de saison existantes si elles existent
        $seasonInfo = null;
        if (file_exists($filePath)) {
            try {
                $seasonInfo = $this->getSeasonInfo();
            } catch (\RuntimeException) {
                // Ignorer l'erreur si pas d'infos de saison existantes
            }
        }

        $data = [
            'season_info' => $seasonInfo ? [
                'id' => $seasonInfo->id,
                'name' => $seasonInfo->name
            ] : [
                'id' => 0,
                'name' => 'Saison inconnue'
            ],
            'dungeons' => []
        ];

        foreach ($dungeons as $dungeon) {
            $data['dungeons'][] = [
                'id' => $dungeon->id,
                'name' => $dungeon->name,
                'short_name' => $dungeon->shortName
            ];
        }

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if (file_put_contents($filePath, $json) === false) {
            throw new \RuntimeException('Impossible d\'écrire le fichier des donjons: ' . $filePath);
        }
    }

    public function addCharacter(Character $character): void
    {
        $filePath = $this->projectDir . '/var/config.json';
        
        // Lire la configuration existante
        $data = ['characters' => []];
        if (file_exists($filePath)) {
            $content = file_get_contents($filePath);
            if ($content !== false) {
                $existingData = json_decode($content, true);
                if (is_array($existingData) && isset($existingData['characters'])) {
                    $data = $existingData;
                }
            }
        }

        // Ajouter le nouveau personnage
        $data['characters'][] = [
            'name' => $character->name,
            'realm' => $character->realm,
            'region' => $character->region,
            'class' => $character->class
        ];

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if (file_put_contents($filePath, $json) === false) {
            throw new \RuntimeException('Impossible d\'écrire le fichier de configuration: ' . $filePath);
        }
    }
}