<?php

namespace App\Data;

use App\Calendar\IntercoreanCalendar;
use Spatie\LaravelData\Data;

/**
 * A day of the Intercorean Calendar: the Gregorian date, with the lunisolar date up to 1896 and
 * the Juche year from 1912 to 2024.
 */
class CalendarDateData extends Data
{
    public function __construct(
        /** YYYY-MM-DD, in the proleptic Gregorian calendar. */
        public string $date,
        public ?int $lunarMonth,
        public ?int $lunarDay,
        /** A leap (intercalary) lunar month. */
        public bool $lunarLeap,
        public ?int $juche,
    ) {}

    public static function fromDate(string $date): self
    {
        return new self(...IntercoreanCalendar::label($date));
    }
}
