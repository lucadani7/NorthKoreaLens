<?php

namespace App\Models;

use App\Launches\AlertBroadcaster;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One North Korean missile launch or weapons test, with the sources it rests on.
 *
 * @property int $id
 * @property string $key
 * @property Carbon $launched_on
 * @property Carbon|null $launched_at
 * @property string $type
 * @property string $status
 * @property string|null $launch_site
 * @property string|null $landing_area
 * @property int|null $missile_count
 * @property int|null $distance_km
 * @property int|null $altitude_km
 * @property bool $excluded_from_counter
 * @property string|null $notes
 * @property list<array{name: string, url: string, role: string}> $sources
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $retracted_at
 */
class LaunchEvent extends Model
{
    /** Seen by one source only, or not yet checked. */
    public const REPORTED = 'reported';

    /** Confirmed by an official statement (JCS, Japan) or by two independent news outlets. */
    public const CONFIRMED = 'confirmed';

    /** Announced by North Korean state media; not confirmed by the South Korean or Japanese military. */
    public const CLAIMED = 'claimed';

    /** Taken back: it was a mistake or turned out not to be a launch. */
    public const RETRACTED = 'retracted';

    public const STATUSES = [self::REPORTED, self::CONFIRMED, self::CLAIMED, self::RETRACTED];

    /** Ballistic missiles, by the range class the sources give (or "ballistic" when they give none). */
    public const BALLISTIC = ['ballistic', 'crbm', 'srbm', 'mrbm', 'irbm', 'icbm'];

    public const TYPES = [
        ...self::BALLISTIC,
        'cruise',
        'air-defense',
        'rocket',
        'satellite',
        'nuclear-test',
        'unidentified',
    ];

    /** official: JCS or the Japanese government; media: a news outlet; claim: North Korean state media. */
    public const ROLES = ['official', 'media', 'claim'];

    protected $fillable = [
        'key',
        'launched_on',
        'launched_at',
        'type',
        'status',
        'launch_site',
        'landing_area',
        'missile_count',
        'distance_km',
        'altitude_km',
        'excluded_from_counter',
        'notes',
        'sources',
        'confirmed_at',
        'retracted_at',
    ];

    /** Every change of a launch refreshes the alert and, if it changed, tells the open pages. */
    protected static function booted(): void
    {
        static::saved(fn () => AlertBroadcaster::refresh());
        static::deleted(fn () => AlertBroadcaster::refresh());
    }

    protected function casts(): array
    {
        return [
            'launched_on' => 'date',
            'launched_at' => 'datetime',
            'missile_count' => 'integer',
            'distance_km' => 'integer',
            'altitude_km' => 'integer',
            'excluded_from_counter' => 'boolean',
            'sources' => 'array',
            'confirmed_at' => 'datetime',
            'retracted_at' => 'datetime',
        ];
    }

    /**
     * The launches that reset "days since the last ballistic missile": confirmed, ballistic, not excluded.
     *
     * @param  Builder<LaunchEvent>  $query
     */
    public function scopeCounted(Builder $query): void
    {
        $query->where('status', self::CONFIRMED)
            ->whereIn('type', self::BALLISTIC)
            ->where('excluded_from_counter', false);
    }

    /**
     * Everything except what was taken back.
     *
     * @param  Builder<LaunchEvent>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', '!=', self::RETRACTED);
    }

    public static function lastCounted(): ?self
    {
        return self::counted()->orderByDesc('launched_on')->orderByDesc('launched_at')->first();
    }

    /** The last launch of any kind that was confirmed or announced by North Korea: a mere report does not count yet. */
    public static function lastOfAnyKind(): ?self
    {
        return self::query()->whereIn('status', [self::CONFIRMED, self::CLAIMED])->orderByDesc('launched_on')->orderByDesc('launched_at')->first();
    }

    public function isBallistic(): bool
    {
        return in_array($this->type, self::BALLISTIC, true);
    }

    public function confirm(): void
    {
        $this->update(['status' => self::CONFIRMED, 'confirmed_at' => now(), 'retracted_at' => null]);
    }

    public function retract(): void
    {
        $this->update(['status' => self::RETRACTED, 'retracted_at' => now()]);
    }

    /**
     * What is wrong with an entry of the data file; an empty list means it can be imported.
     * A confirmed launch needs an official source or two different news outlets.
     *
     * @param  array<string, mixed>  $entry
     * @return list<string>
     */
    public static function problems(array $entry): array
    {
        $problems = [];
        $key = is_string($entry['key'] ?? null) ? $entry['key'] : '';

        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $key) !== 1) {
            return ['The key must be lowercase words joined by hyphens.'];
        }

        $date = $entry['launched_on'] ?? null;

        if (! is_string($date) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || strtotime($date) === false) {
            $problems[] = "{$key}: launched_on must be a date like 2026-09-20.";
        }

        if (isset($entry['launched_at']) && (! is_string($entry['launched_at']) || strtotime($entry['launched_at']) === false)) {
            $problems[] = "{$key}: launched_at is not a valid time.";
        }

        if (! in_array($entry['type'] ?? null, self::TYPES, true)) {
            $problems[] = "{$key}: unknown type.";
        }

        $status = $entry['status'] ?? null;

        if (! in_array($status, self::STATUSES, true)) {
            $problems[] = "{$key}: unknown status.";
        }

        $sources = is_array($entry['sources'] ?? null) ? $entry['sources'] : [];

        if ($sources === []) {
            $problems[] = "{$key}: at least one source is required.";
        }

        $official = 0;
        $outlets = [];

        foreach ($sources as $source) {
            $name = is_array($source) && is_string($source['name'] ?? null) ? $source['name'] : '';
            $url = is_array($source) && is_string($source['url'] ?? null) ? $source['url'] : '';
            $role = is_array($source) ? ($source['role'] ?? null) : null;

            if ($name === '' || ! str_starts_with($url, 'https://') || ! in_array($role, self::ROLES, true)) {
                $problems[] = "{$key}: every source needs a name, an https link and a role (official, media or claim).";

                continue;
            }

            if (str_contains($url, '.kp/')) {
                $problems[] = "{$key}: no links to .kp sites.";
            }

            $official += $role === 'official' ? 1 : 0;

            if ($role === 'media') {
                $outlets[$name] = true;
            }
        }

        if ($status === self::CONFIRMED && $official === 0 && count($outlets) < 2) {
            $problems[] = "{$key}: confirmed needs an official source or two different news outlets.";
        }

        return $problems;
    }
}
