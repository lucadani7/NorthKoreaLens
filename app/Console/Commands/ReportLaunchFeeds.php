<?php

namespace App\Console\Commands;

use App\Launches\FeedReader;
use App\Launches\LaunchHeadline;
use Illuminate\Console\Command;
use Throwable;

/**
 * Shows what the scanner sees in the live feeds and what its rules make of each headline. It changes nothing:
 * use it to check that real launch reports are recognised and that nothing unrelated is.
 */
class ReportLaunchFeeds extends Command
{
    protected $signature = 'nk-alert:report {--all : Show every headline, not only those about North Korea}';

    protected $description = 'Show which headlines in the feeds the launch scanner takes for launch reports';

    public function handle(FeedReader $reader): int
    {
        /** @var list<array{name: string, url: string}> $feeds */
        $feeds = config('launch_alert.feeds');
        $rows = [];
        $total = 0;
        $matched = 0;
        $near = 0;

        foreach ($feeds as $feed) {
            try {
                $items = $reader->read($feed['name'], $feed['url']);
            } catch (Throwable $exception) {
                $this->error("{$feed['name']}: {$exception->getMessage()}");

                continue;
            }

            foreach ($items as $item) {
                $total++;
                $type = LaunchHeadline::type($item['title']);
                $nearMiss = LaunchHeadline::nearMiss($item['title']);
                $matched += $type !== null ? 1 : 0;
                $near += $nearMiss ? 1 : 0;

                if ($this->option('all') || $type !== null || LaunchHeadline::aboutNorthKorea($item['title'])) {
                    $rows[] = [
                        $item['published']->setTimezone('Asia/Seoul')->format('m-d H:i'),
                        $item['outlet'],
                        $type !== null ? "LAUNCH ({$type})" : ($nearMiss ? 'near miss' : '-'),
                        mb_strimwidth($item['title'], 0, 90, '…'),
                    ];
                }
            }
        }

        $this->table(['Seoul time', 'Outlet', 'Rules say', 'Headline'], $rows);
        $this->info("{$total} headline(s) read: {$matched} taken for launches, {$near} near misses.");

        return self::SUCCESS;
    }
}
