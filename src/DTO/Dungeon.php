<?php

namespace App\DTO;

readonly class Dungeon
{
    public function __construct(
        public int $id,
        public string $shortName,
        public string $name,
    ) {
    }
}
