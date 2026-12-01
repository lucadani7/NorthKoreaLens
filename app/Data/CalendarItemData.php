<?php

namespace App\Data;

use Spatie\LaravelData\Data;

/** Something in the Intercorean Calendar on one day, in the visitor's language. */
class CalendarItemData extends Data
{
    public function __construct(
        public string $key,
        /** holiday, religious or event. */
        public string $kind,
        /** north, south or intercorean. */
        public string $side,
        /** For a religious day: buddhist, christian, cheondoist, won-buddhist, confucian or muslim. */
        public ?string $community,
        public string $name,
        public string $description,
        /** The day it falls on. */
        public CalendarDateData $date,
        /** For an event: the day it happened. */
        public ?CalendarDateData $original,
        /** For an event: the years since it happened (0 in that year). */
        public ?int $years,
        /** @var list<string> Days off in South Korea, with the days around it (Seollal, Chuseok). */
        public array $daysOff,
        /** @var list<string> Substitute days off in South Korea, when it falls on a weekend or another holiday. */
        public array $substitutes,
        /** @var list<string> "Title: https://…" lines. */
        public array $sources,
        /** @var list<CalendarPostData> */
        public array $posts,
    ) {}
}
