<?php

namespace App\Data;

use Spatie\LaravelData\Data;

/** The article a price comes from. */
class MarketSourceData extends Data
{
    public function __construct(
        public string $key,
        /** The newsroom: Daily NK, ASIAPRESS… */
        public string $name,
        public string $title,
        public string $url,
    ) {}
}
