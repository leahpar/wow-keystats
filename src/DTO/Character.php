<?php

namespace App\DTO;

readonly class Character
{
    public function __construct(
        public string $name,
        public string $realm,
        public string $region,
        public string $class
    ) {
    }

    public function getRealmSlug(): string
    {
        return strtolower(str_replace([' ', "'"], '-', $this->realm));
    }
}