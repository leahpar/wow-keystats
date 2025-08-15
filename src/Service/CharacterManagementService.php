<?php

namespace App\Service;

use App\DTO\Character;
use App\Service\ApiServiceInterface;
use App\Service\ConfigurationService;

class CharacterManagementService
{
    private readonly ApiServiceInterface $blizzardApiService;

    public function __construct(
        private readonly ApiServiceInterface $apiService,
        private readonly ConfigurationService $configService,
        ApiServiceFactory $apiServiceFactory,
    ) {
        if ($this->apiService->getProviderName() === 'blizzard') {
            $this->blizzardApiService = $this->apiService;
        }
        else {
            $this->blizzardApiService = $apiServiceFactory->create('blizzard');
        }
    }

    /**
     * Ajoute un personnage à la configuration après validation via l'API Blizzard
     * @return array<string, mixed>
     */
    public function addCharacter(string $name, string $realm, string $region = 'eu', ?string $class = null): array
    {
        // Récupérer les données du personnage via l'API
        $characterData = $this->apiService->getCharacterProfileByName($name, $realm, $region);
        
        if (!$characterData) {
            return [
                'success' => false,
                'error' => "Personnage {$name}-{$realm} introuvable sur l'API Blizzard"
            ];
        }

        // Utiliser le nom et serveur corrects récupérés de l'API (avec la bonne casse)
        if (isset($characterData['name'])) {
            $name = $characterData['name'];
        }
        
        if (isset($characterData['realm']['name'])) {
            $realm = $characterData['realm']['name'];
        }
        
        // Récupérer la classe en français et anglais
        $classEn = null;
        if (!$class && isset($characterData['character_class']['name'])) {
            $class = $characterData['character_class']['name'];
        } elseif (!$class) {
            $class = 'Inconnu';
        }
        
        // Récupérer la classe en anglais depuis l'API
        if (isset($characterData['class'])) {
            $classEn = strtolower($characterData['class']);
        }
        if (isset($characterData['character_class']['key']['href'])) {
            // Extraire l'identifiant de classe depuis l'URL
            $classUrl = $characterData['character_class']['key']['href'];
            if (preg_match('/playable-class\/(\d+)/', $classUrl, $matches)) {
                $classId = $matches[1];
                $classEn = $this->getClassEnglishName($classId);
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

        // Vérifier si le personnage existe déjà
        if ($this->characterExists($character)) {
            return [
                'success' => false,
                'error' => "Le personnage {$name}-{$realm} ({$region}) existe déjà dans la configuration",
                'character' => $character
            ];
        }

        // Ajouter le personnage
        $this->configService->addCharacter($character);
        
        return [
            'success' => true,
            'character' => $character,
            'message' => "Personnage {$name}-{$realm} ajouté avec succès !"
        ];
    }

    /**
     * Vérifie si un personnage existe déjà dans la configuration
     */
    public function characterExists(Character $character): bool
    {
        $existingCharacters = $this->configService->getCharacters();
        foreach ($existingCharacters as $existing) {
            if ($existing->name === $character->name && 
                $existing->realm === $character->realm && 
                $existing->region === $character->region) {
                return true;
            }
        }
        return false;
    }

    /**
     * Récupère les membres d'une guilde via l'API Blizzard
     * @return array<string, mixed>
     */
    public function getGuildMembers(string $guildName, string $realm, string $region = 'eu'): array
    {
        try {
            // NB: appel explicite à l'API Blizzard (endpoint non disponible dans Raider.IO)
            $guildData = $this->blizzardApiService->getGuildRoster($guildName, $realm, $region);

            if (!$guildData || !isset($guildData['members'])) {
                return [
                    'success' => false,
                    'error' => "Guilde {$guildName}-{$realm} introuvable ou sans membres"
                ];
            }

            $members = [];
            foreach ($guildData['members'] as $member) {
                if (!isset($member['character'])) {
                    continue;
                }

                $character = $member['character'];
                
                // Récupérer le nom du serveur depuis realm.slug ou fallback sur realm.name
                $realmName = $character['realm']['slug'] ?? 'inconnu';
                
                // Récupérer la classe via l'ID si le nom n'est pas disponible
                $className = 'Inconnu';
                if (isset($character['playable_class']['id'])) {
                    $classId = (string) $character['playable_class']['id'];
                    $className = $this->getClassFrenchName($classId) ?? 'Inconnu';
                }
                
                $members[] = [
                    'name' => $character['name'],
                    'realm' => $realmName,
                    'level' => $character['level'] ?? 0,
                    'class' => $className,
                    'rank' => $member['rank'] ?? 0
                ];
            }

            return [
                'success' => true,
                'members' => $members,
                'guild_name' => $guildData['guild']['name'] ?? $guildName,
                'guild_realm' => $guildData['guild']['realm']['name'] ?? $realm
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Erreur lors de la récupération des membres: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Importe les membres d'une guilde dans la configuration
     * @return array<string, mixed>
     */
    public function importGuildMembers(string $guildName, string $realm, string $region = 'eu', int $minLevel = 80): array
    {
        $guildResult = $this->getGuildMembers($guildName, $realm, $region);
        
        if (!$guildResult['success']) {
            return $guildResult;
        }

        $added = [];
        $skipped = [];
        $errors = [];

        foreach ($guildResult['members'] as $member) {
            // Filtrer par niveau exact 80
            if ($member['level'] !== 80) {
                $skipped[] = "{$member['name']} (niveau {$member['level']})";
                continue;
            }

            $result = $this->addCharacter(
                $member['name'],
                $member['realm'],
                $region,
                $member['class']
            );

            if ($result['success']) {
                $added[] = $result['character'];
            } else {
                if (str_contains($result['error'], 'existe déjà')) {
                    $skipped[] = "{$member['name']} (déjà présent)";
                } else {
                    $errors[] = "{$member['name']}: {$result['error']}";
                }
            }
        }

        return [
            'success' => true,
            'guild_name' => $guildResult['guild_name'],
            'guild_realm' => $guildResult['guild_realm'],
            'added' => $added,
            'skipped' => $skipped,
            'errors' => $errors,
            'summary' => [
                'total_members' => count($guildResult['members']),
                'added_count' => count($added),
                'skipped_count' => count($skipped),
                'error_count' => count($errors)
            ]
        ];
    }

    private function getClassEnglishName(string $classId): ?string
    {
        $classMap = [
            '1' => 'warrior',
            '2' => 'paladin',
            '3' => 'hunter',
            '4' => 'rogue',
            '5' => 'priest',
            '6' => 'deathknight',
            '7' => 'shaman',
            '8' => 'mage',
            '9' => 'warlock',
            '10' => 'monk',
            '11' => 'druid',
            '12' => 'demonhunter',
            '13' => 'evoker'
        ];

        return $classMap[$classId] ?? null;
    }

    private function getClassFrenchName(string $classId): ?string
    {
        $classMap = [
            '1' => 'Guerrier',
            '2' => 'Paladin', 
            '3' => 'Chasseur',
            '4' => 'Voleur',
            '5' => 'Prêtre',
            '6' => 'Chevalier de la mort',
            '7' => 'Chaman',
            '8' => 'Mage',
            '9' => 'Démoniste',
            '10' => 'Moine',
            '11' => 'Druide',
            '12' => 'Chasseur de démons',
            '13' => 'Évocateur'
        ];

        return $classMap[$classId] ?? null;
    }
}
