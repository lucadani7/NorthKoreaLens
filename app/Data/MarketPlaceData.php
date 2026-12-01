<?php

namespace App\Data;

use Spatie\LaravelData\Data;

/** Where a price was recorded: a city, or a region when the source gives no city. */
class MarketPlaceData extends Data
{
    public function __construct(
        public string $key,
        public string $name,
    ) {}
}
