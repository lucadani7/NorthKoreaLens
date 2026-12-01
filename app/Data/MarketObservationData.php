<?php

namespace App\Data;

use Spatie\LaravelData\Data;

/** One price on one day, in North Korean won. */
class MarketObservationData extends Data
{
    public function __construct(
        /** YYYY-MM-DD, the day of the survey. */
        public string $date,
        public string $place,
        public string $item,
        public int $price,
        public string $source,
    ) {}
}
