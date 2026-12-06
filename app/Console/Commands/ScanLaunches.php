<?php

namespace App\Console\Commands;

use App\Launches\FeedReader;
use App\Launches\LaunchScanner;
use App\Launches\PhoneAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Reads the news feeds (Yonhap, NHK) and the USGS earthquake feed once a minute and adds launch reports to
 * the launch log. NK_ALERT_SCAN=false stops it; NK_ALERT_AUTO=false keeps it from confirming on its own.
 * When a feed fails several minutes in a row, the owner gets a message on the phone, and another when it is back.
 */
class ScanLaunches extends Command
{
    protected $signature = 'nk-alert:scan';

    protected $description = 'Add launch reports from the news feeds to the launch log';

    public function handle(LaunchScanner $scanner, FeedReader $reader, PhoneAlert $phone): int
    {
        if (! config('launch_alert.scan')) {
            $this->info('The scanner is off (NK_ALERT_SCAN=false).');

            return self::SUCCESS;
        }

        $items = [];

        /** @var list<array{name: string, url: string}> $feeds */
        $feeds = config('launch_alert.feeds');

        foreach ($feeds as $feed) {
            try {
                $found = $reader->read($feed['name'], $feed['url']);

                // A feed that answers but holds no items is as useless as one that does not answer.
                if ($found === []) {
                    throw new RuntimeException('the feed has no items');
                }

                $items = [...$items, ...$found];
                $this->feedWorks($feed['name'], $phone);
            } catch (Throwable $exception) {
                $this->feedFailed($feed['name'], $exception->getMessage(), $phone);
            }
        }

        $changed = $scanner->scan($items);

        try {
            $seismic = Http::timeout(10)->retry(1, 500)->get((string) config('launch_alert.seismic_feed'))->throw()->json('features');
            $changed += $scanner->scanSeismic(is_array($seismic) ? array_values($seismic) : []);
            $this->feedWorks('USGS', $phone);
        } catch (Throwable $exception) {
            $this->feedFailed('USGS', $exception->getMessage(), $phone);
        }

        $this->info("{$changed} change(s) in the launch log.");

        return self::SUCCESS;
    }

    private function feedFailed(string $name, string $message, PhoneAlert $phone): void
    {
        Log::warning('launch-scan: feed failed', ['feed' => $name, 'error' => $message]);
        $this->warn("{$name}: {$message}");

        $key = "launch-scan:failures:{$name}";
        Cache::add($key, 0, 86400);
        $failures = Cache::increment($key);

        // One message when the limit is reached, not one a minute.
        if ($failures === (int) config('launch_alert.feed_failure_alert_after')) {
            $phone->send("Feed {$name} is failing", "{$name} has failed {$failures} times in a row ({$message}). Launches reported only there are missed.", 'high');
        }
    }

    private function feedWorks(string $name, PhoneAlert $phone): void
    {
        $failures = (int) Cache::pull("launch-scan:failures:{$name}");

        if ($failures >= (int) config('launch_alert.feed_failure_alert_after')) {
            $phone->send("Feed {$name} is back", "{$name} works again after {$failures} failed minutes.");
        }
    }
}
