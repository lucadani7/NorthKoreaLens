<?php

namespace App\Console\Commands;

use App\Launches\PhoneAlert;
use App\Links\LinkChecker;
use App\Links\LinkCollector;
use App\Links\LinkResult;
use App\Models\LinkCheck;
use Illuminate\Console\Command;

/**
 * Visits the external addresses the site points to and notes which are dead. One failure may be a site that
 * was down for a minute, so the owner's phone is told only about a link that failed in several runs in a row,
 * and only once.
 */
class CheckLinks extends Command
{
    private const GROUPS = ['data', 'pages', 'sources'];

    /** Places for --only: the files and sources above, or only the links of posts (see --posts). */
    private const PLACES = ['data', 'pages', 'sources', 'posts'];

    protected $signature = 'links:check
        {--only= : Only one place: data (posts, launches, calendar, glossary), pages, sources or posts (only the links set by --posts)}
        {--posts=0 : Also check the "original article" link of this many posts, the longest unchecked first}
        {--no-alert : Do not message the owner}';

    protected $description = 'Check the external links of the site and report the dead ones';

    public function handle(LinkCollector $collector, LinkChecker $checker, PhoneAlert $phone): int
    {
        $only = $this->option('only');

        if ($only !== null && ! in_array($only, self::PLACES, true)) {
            $this->error('--only must be one of: '.implode(', ', self::PLACES).'.');

            return self::INVALID;
        }

        $links = [];

        foreach (self::GROUPS as $group) {
            if ($only === null || $only === $group) {
                $links = $this->merge($links, match ($group) {
                    'data' => $collector->data(),
                    'pages' => $collector->pages(),
                    default => $collector->sources(),
                });
            }
        }

        $links = $this->merge($links, $collector->posts((int) $this->option('posts')));
        $this->info(count($links).' addresses to visit.');

        $checks = [];

        foreach ($this->spread($links) as $url => $places) {
            $checks[] = $this->record($url, $places, $checker->check($url));
            usleep((int) config('links.delay_ms') * 1000);
        }

        $this->report($checks);

        if (! $this->option('no-alert')) {
            $this->tellOwner($checks, $phone);
        }

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $places
     */
    private function record(string $url, array $places, LinkResult $result): LinkCheck
    {
        $check = LinkCheck::firstOrNew(['url_hash' => LinkCheck::hash($url)]);

        $check->fill([
            'url' => $url,
            'status' => $result->status,
            'http_status' => $result->httpStatus,
            'final_url' => $result->finalUrl,
            'error' => $result->error,
            'used_in' => $places,
            'checked_at' => now(),
        ]);

        if ($result->isProblem()) {
            $check->failures++;
            $check->failing_since ??= now();
        } elseif ($result->status !== LinkResult::BLOCKED) {
            // A site that refuses robots says nothing either way: the count is left as it was.
            $check->failures = 0;
            $check->failing_since = null;
            $check->alerted_at = null;
            $check->last_ok_at = now();
        }

        $check->save();

        return $check;
    }

    /** @param  list<LinkCheck>  $checks */
    private function report(array $checks): void
    {
        $counts = array_count_values(array_map(fn (LinkCheck $check) => $check->status, $checks));

        $this->table(
            ['Status', 'HTTP', 'In a row', 'Address', 'Used in'],
            collect($checks)
                ->filter(fn (LinkCheck $check) => in_array($check->status, [LinkResult::DEAD, LinkResult::UNREACHABLE], true))
                ->map(fn (LinkCheck $check) => [$check->status, $check->http_status ?? $check->error, $check->failures, $check->url, implode(', ', $check->used_in ?? [])])
                ->values()
                ->all(),
        );

        $blocked = array_values(array_filter($checks, fn (LinkCheck $check) => $check->status === LinkResult::BLOCKED));

        if ($blocked !== []) {
            $this->line('Could not be checked (the site refuses robots; open these by hand now and then):');

            foreach ($blocked as $check) {
                $this->line("  {$check->http_status}  {$check->url}");
            }
        }

        foreach ($checks as $check) {
            if ($check->status === LinkResult::MOVED) {
                $this->line("Moved: {$check->url} → {$check->final_url} (".implode(', ', $check->used_in ?? []).')');
            }
        }

        $this->info(sprintf(
            '%d ok, %d moved, %d dead, %d unreachable, %d blocked.',
            $counts[LinkResult::OK] ?? 0,
            $counts[LinkResult::MOVED] ?? 0,
            $counts[LinkResult::DEAD] ?? 0,
            $counts[LinkResult::UNREACHABLE] ?? 0,
            $counts[LinkResult::BLOCKED] ?? 0,
        ));
    }

    /** @param  list<LinkCheck>  $checks */
    private function tellOwner(array $checks, PhoneAlert $phone): void
    {
        $due = array_values(array_filter($checks, fn (LinkCheck $check) => in_array($check->status, [LinkResult::DEAD, LinkResult::UNREACHABLE], true)
            && $check->failures >= (int) config('links.alert_after')
            && $check->alerted_at === null));

        if ($due === []) {
            return;
        }

        $lines = array_map(fn (LinkCheck $check) => "{$check->url} (".implode(', ', $check->used_in ?? []).')', array_slice($due, 0, 8));

        if (count($due) > 8) {
            $lines[] = '… and '.(count($due) - 8).' more';
        }

        $phone->send(count($due).' dead link(s) on NK Lens', implode("\n", $lines), 'default', url('/admin'), 'link');

        foreach ($due as $check) {
            $check->update(['alerted_at' => now()]);
        }
    }

    /**
     * @param  array<string, list<string>>  $into
     * @param  array<string, list<string>>  $more
     * @return array<string, list<string>>
     */
    private function merge(array $into, array $more): array
    {
        foreach ($more as $url => $places) {
            $into[$url] = array_values(array_unique([...($into[$url] ?? []), ...$places]));
        }

        return $into;
    }

    /**
     * The addresses in an order that never visits one site twice in a row: one from each site in turn.
     *
     * @param  array<string, list<string>>  $links
     * @return array<string, list<string>>
     */
    private function spread(array $links): array
    {
        $byHost = [];

        foreach ($links as $url => $places) {
            $byHost[(string) parse_url($url, PHP_URL_HOST)][$url] = $places;
        }

        $ordered = [];

        while ($byHost !== []) {
            foreach ($byHost as $host => $urls) {
                $url = array_key_first($urls);
                $ordered[$url] = $urls[$url];
                unset($byHost[$host][$url]);

                if ($byHost[$host] === []) {
                    unset($byHost[$host]);
                }
            }
        }

        return $ordered;
    }
}
