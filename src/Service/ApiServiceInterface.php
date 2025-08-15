<?php

namespace App\Service;

use App\DTO\Character;
use App\DTO\Dungeon;

interface ApiServiceInterface
{
    public function getProviderName(): string;

    /**
     * @return array<string, mixed>|null
     */
    public function getCharacterProfile(Character $character): ?array;

    /**
     * @return array<string, mixed>|null
     */
    public function getCharacterSeasonData(Character $character, int $seasonId): ?array;

    /**
     * @return array<string, mixed>|null
     */
    public function getCharacterWeeklyData(Character $character): ?array;

    /**
     * @return array<string, mixed>|null
     */
    public function getCharacterProfileByName(string $name, string $realm, string $region = 'eu'): ?array;

    /**
     * @return Dungeon[]
     */
    public function getAllDungeons(): array;

    /**
     * @return Dungeon[]
     */
    public function getSeasonDungeons(int $seasonId): array;

    /**
     * @return array<string, mixed>
     */
    public function getGuildRoster(string $guildName, string $realm, string $region = 'eu'): array;
}
