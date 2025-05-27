<?php

namespace App\DTO;

readonly class SeasonInfo
{
    public function __construct(
        public int $id,
        public string $name
    ) {
    }
}