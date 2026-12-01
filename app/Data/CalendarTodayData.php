<?php

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * Today in the Intercorean Calendar, and the next day that has something, so a day with nothing
 * still points somewhere.
 */
class CalendarTodayData extends Data
{
    public function __construct(
        public CalendarDayData $today,
        public ?CalendarDayData $next,
    ) {}
}
