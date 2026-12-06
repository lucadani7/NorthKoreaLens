<?php

namespace App\Data;

use App\Calendar\IntercoreanCalendar;
use App\Models\LaunchEvent;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Data;

/** "Days since the last confirmed ballistic missile", counted in Korean time like the calendar. */
class LaunchCounterData extends Data
{
    public function __construct(
        /** Whole days since the last counted launch; null while the log has none. */
        public ?int $days,
        /** The date of that launch in Korea, YYYY-MM-DD. */
        public ?string $lastBallisticOn,
        /** The date of the last launch of any kind (cruise missile, rocket, projectile…), YYYY-MM-DD. */
        public ?string $lastAnyOn,
    ) {}

    public static function current(): self
    {
        $ballistic = LaunchEvent::lastCounted();
        $any = LaunchEvent::lastOfAnyKind();
        $today = now(IntercoreanCalendar::TIME_ZONE)->startOfDay();

        return new self(
            days: $ballistic === null ? null : (int) floor(Carbon::parse($ballistic->launched_on->toDateString(), IntercoreanCalendar::TIME_ZONE)->startOfDay()->diffInDays($today)),
            lastBallisticOn: $ballistic?->launched_on->toDateString(),
            lastAnyOn: $any?->launched_on->toDateString(),
        );
    }
}
