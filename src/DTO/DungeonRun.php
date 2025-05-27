<?php

namespace App\DTO;

readonly class DungeonRun
{
    public function __construct(
        public int $dungeonId,
        public ?int $seasonBest,
        public ?int $weeklyBest
    ) {
    }
}