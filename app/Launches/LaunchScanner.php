<?php

namespace App\Launches;

use App\Models\LaunchEvent;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Turns news reports into entries of the launch log. A first report adds the launch as "reported". When a
 * second, different outlet reports the same launch within a few minutes, the launch is confirmed on its own
 * (unless NK_ALERT_AUTO is off). A person can still retract or correct it in the admin panel.
 *
 * @phpstan-type Item array{outlet: string, title: string, url: string, published: CarbonInterface}
 */
class LaunchScanner
{
    public function __construct(private readonly PhoneAlert $phone) {}

    /** Where the Punggye-ri nuclear test site is: a shallow earthquake near it can be a nuclear test. */
    private const TEST_SITE = ['latMin' => 40.8, 'latMax' => 41.8, 'lonMin' => 128.5, 'lonMax' => 129.7];

    /**
     * @param  list<Item>  $items
     * @return int How many entries were added or got another source.
     */
    public function scan(array $items): int
    {
        usort($items, fn (array $a, array $b) => $a['published'] <=> $b['published']);
        $changed = 0;

        foreach ($items as $item) {
            if ($this->tooOld($item['published'])) {
                continue;
            }

            $type = LaunchHeadline::type($item['title']);

            if ($type === null) {
                // Read these now and then: if a real launch shows up here, the rules are too strict.
                if (LaunchHeadline::nearMiss($item['title'])) {
                    Log::info('launch-scan: near miss', ['outlet' => $item['outlet'], 'title' => $item['title']]);
                }

                continue;
            }

            if ($this->known($item['url'])) {
                continue;
            }

            // How late each outlet is, to see whether the feeds are fast enough.
            Log::info('launch-scan: report', [
                'outlet' => $item['outlet'],
                'title' => $item['title'],
                'lag_seconds' => (int) $item['published']->diffInSeconds(now(), true),
            ]);

            $changed += $this->add($item['outlet'], $item['url'], $item['published'], $type) ? 1 : 0;
        }

        return $changed;
    }

    /**
     * @param  list<array<string, mixed>>  $features  The "features" of a USGS GeoJSON feed.
     * @return int How many possible nuclear tests were added.
     */
    public function scanSeismic(array $features): int
    {
        $changed = 0;

        foreach ($features as $feature) {
            $coordinates = data_get($feature, 'geometry.coordinates');
            $coordinates = is_array($coordinates) ? array_values($coordinates) : [];
            $url = data_get($feature, 'properties.url');
            $url = is_string($url) ? $url : '';
            $milliseconds = data_get($feature, 'properties.time');

            if (count($coordinates) < 2 || $url === '' || ! is_numeric($milliseconds) || ! str_starts_with($url, 'https://')) {
                continue;
            }

            [$lon, $lat] = [(float) $coordinates[0], (float) $coordinates[1]];
            $near = $lat >= self::TEST_SITE['latMin'] && $lat <= self::TEST_SITE['latMax']
                && $lon >= self::TEST_SITE['lonMin'] && $lon <= self::TEST_SITE['lonMax'];

            if (! $near || $this->known($url)) {
                continue;
            }

            $time = now()->setTimestamp((int) floor(((float) $milliseconds) / 1000));

            if ($this->tooOld($time)) {
                continue;
            }

            // An earthquake is not yet a nuclear test: the entry stays "reported" until a person confirms it.
            $changed += $this->add('USGS', $url, $time, 'nuclear-test') ? 1 : 0;
        }

        return $changed;
    }

    private function tooOld(CarbonInterface $published): bool
    {
        return $published->lt(now()->subMinutes((int) config('launch_alert.max_age_minutes')));
    }

    /** Whether a recent launch already lists this link. */
    private function known(string $url): bool
    {
        return LaunchEvent::query()
            ->where('created_at', '>=', now()->subDays(3))
            ->get(['sources'])
            ->contains(fn (LaunchEvent $launch) => collect($launch->sources)->contains(fn (array $source) => $source['url'] === $url));
    }

    private function add(string $outlet, string $url, CarbonInterface $published, string $type): bool
    {
        $day = $published->copy()->setTimezone('Asia/Seoul')->toDateString();
        $source = ['name' => $outlet, 'url' => $url, 'role' => 'media'];

        $launch = LaunchEvent::query()
            ->whereIn('status', [LaunchEvent::REPORTED, LaunchEvent::CONFIRMED])
            ->where('key', 'like', 'auto-%')
            ->whereDate('launched_on', $day)
            ->where('created_at', '>=', now()->subHours(3))
            ->get()
            ->first(fn (LaunchEvent $candidate) => ($candidate->type === 'nuclear-test') === ($type === 'nuclear-test'));

        if ($launch !== null) {
            if (collect($launch->sources)->contains(fn (array $existing) => $existing['name'] === $outlet)) {
                return false;
            }

            $launch->update([
                'sources' => [...$launch->sources, $source],
                // A later report can say what the first one did not ("ballistic").
                'type' => $launch->type === 'unidentified' ? $type : $launch->type,
            ]);
            $this->confirmIfReady($launch->refresh());

            return true;
        }

        if (! $this->mayAdd()) {
            Log::warning('launch-scan: too many new launches this hour, ignoring a report', ['outlet' => $outlet, 'url' => $url]);

            return false;
        }

        $launch = LaunchEvent::create([
            'key' => 'auto-'.now()->format('YmdHis').'-'.substr(md5($url), 0, 4),
            'launched_on' => $day,
            'type' => $type,
            'status' => LaunchEvent::REPORTED,
            'sources' => [$source],
        ]);

        $this->phone->send(
            $type === 'nuclear-test' ? 'Seismic event near Punggye-ri' : 'North Korean launch reported',
            "{$type}: {$outlet}. Not confirmed yet.",
            $type === 'nuclear-test' ? 'urgent' : 'default',
        );

        return true;
    }

    private function confirmIfReady(LaunchEvent $launch): void
    {
        if (! config('launch_alert.auto_confirm')
            || $launch->status !== LaunchEvent::REPORTED
            || $launch->type === 'nuclear-test'
            || $launch->created_at->lt(now()->subMinutes((int) config('launch_alert.confirm_within_minutes')))) {
            return;
        }

        $media = collect($launch->sources)->where('role', 'media')->pluck('name')->unique();

        if ($media->count() < 2) {
            return;
        }

        $launch->confirm();
        Log::info('launch-scan: confirmed on its own', ['key' => $launch->key, 'outlets' => $media->all()]);
        $this->phone->send(
            'North Korean launch CONFIRMED',
            "{$launch->type}: ".$media->implode(', ').'. The alert is live; retract it if it is wrong.',
            $launch->isBallistic() ? 'urgent' : 'high',
        );
    }

    /** At most a few new launches an hour: more means a pattern is misfiring. */
    private function mayAdd(): bool
    {
        $key = 'launch-alert:new:'.now()->format('YmdH');
        Cache::add($key, 0, 3700);

        return Cache::increment($key) <= (int) config('launch_alert.max_new_per_hour');
    }
}
