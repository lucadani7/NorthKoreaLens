<?php

namespace App\Data;

use Spatie\LaravelData\Data;

/** One source of a launch: an official statement, a news outlet or North Korean state media (as reported by others). */
class LaunchSourceData extends Data
{
    public function __construct(
        public string $name,
        public string $url,
        /** official, media or claim. */
        public string $role,
    ) {}
}
