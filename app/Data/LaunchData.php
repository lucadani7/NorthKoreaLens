<?php

namespace App\Data;

use App\Models\LaunchEvent;
use Spatie\LaravelData\Data;

/** A launch in the log. */
class LaunchData extends Data
{
    public function __construct(
        public string $key,
        /** The date in Korea (UTC+9), YYYY-MM-DD. */
        public string $launchedOn,
        /** The exact moment (ISO 8601, UTC), when the sources give it. */
        public ?string $launchedAt,
        public string $type,
        /** confirmed, reported or claimed. */
        public string $status,
        public ?string $launchSite,
        /** east-sea or yellow-sea. */
        public ?string $landingArea,
        public ?int $missileCount,
        public ?int $distanceKm,
        public ?int $altitudeKm,
        /** Whether it counts as a confirmed ballistic launch for the counter. */
        public bool $counted,
        /** Written by the team, in English. */
        public ?string $note,
        /** @var list<LaunchSourceData> */
        public array $sources,
    ) {}

    public static function fromModel(LaunchEvent $launch): self
    {
        return new self(
            key: $launch->key,
            launchedOn: $launch->launched_on->toDateString(),
            launchedAt: $launch->launched_at?->toIso8601String(),
            type: $launch->type,
            status: $launch->status,
            launchSite: $launch->launch_site,
            landingArea: $launch->landing_area,
            missileCount: $launch->missile_count,
            distanceKm: $launch->distance_km,
            altitudeKm: $launch->altitude_km,
            counted: $launch->status === LaunchEvent::CONFIRMED && $launch->isBallistic() && ! $launch->excluded_from_counter,
            note: $launch->notes,
            sources: array_map(
                fn (array $source) => new LaunchSourceData($source['name'], $source['url'], $source['role']),
                $launch->sources,
            ),
        );
    }
}
