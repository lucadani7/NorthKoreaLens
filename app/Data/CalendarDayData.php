<?php

namespace App\Data;

use Spatie\LaravelData\Data;

/** A day of the Intercorean Calendar and what falls on it. */
class CalendarDayData extends Data
{
    public function __construct(
        public CalendarDateData $date,
        /** @var list<CalendarItemData> */
        public array $items,
        /** Days from today, for the next day with something (null for today itself). */
        public ?int $inDays = null,
    ) {}
}
