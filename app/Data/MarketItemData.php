<?php

namespace App\Data;

use Spatie\LaravelData\Data;

/** A good or a currency whose black market price is tracked, in the visitor's language. */
class MarketItemData extends Data
{
    public function __construct(
        public string $key,
        public string $name,
        /** "kg" for won per kilogram, "usd" or "cny" for won per unit of that currency. */
        public string $unit,
    ) {}
}
