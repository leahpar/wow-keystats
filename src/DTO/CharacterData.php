<?php

namespace App\DTO;

readonly class CharacterData
{
    /**
     * @param DungeonRun[] $dungeons
     */
    public function __construct(
        public string $name,
        public int $mythicPlusScore,
        public array $dungeons,
        public ?string $classEn = null,
        public ?string $class = null
    ) {
    }
}