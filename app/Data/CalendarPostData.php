<?php

namespace App\Data;

use Spatie\LaravelData\Data;

/** One of our articles about a calendar entry. */
class CalendarPostData extends Data
{
    public function __construct(
        public int $id,
        public string $title,
    ) {}
}
