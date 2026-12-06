<?php

namespace App\Console\Commands;

use App\Models\LaunchEvent;
use Illuminate\Console\Command;
use JsonException;

/**
 * Loads the launch log from database/data/launches/launches.json into the launch_events table.
 * Running it again updates the launches of the file and leaves every other one (found by the scanner or
 * added in the admin panel) alone. One mistake in the file and nothing is imported.
 */
class ImportLaunches extends Command
{
    protected $signature = 'launches:import {file? : Path to the JSON file (default: database/data/launches/launches.json)}';

    protected $description = 'Load the launch log, with its sources, into the database';

    public function handle(): int
    {
        $path = (string) ($this->argument('file') ?? database_path('data/launches/launches.json'));

        if (! is_file($path)) {
            $this->error("No file at {$path}.");

            return self::FAILURE;
        }

        try {
            /** @var array{launches?: list<array<string, mixed>>} $data */
            $data = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            $this->error('The file is not valid JSON: '.$e->getMessage());

            return self::FAILURE;
        }

        $entries = $data['launches'] ?? [];
        $problems = [];
        $keys = [];

        foreach ($entries as $entry) {
            $problems = [...$problems, ...LaunchEvent::problems($entry)];
            $key = is_string($entry['key'] ?? null) ? $entry['key'] : '';

            if (isset($keys[$key])) {
                $problems[] = "{$key}: the key appears twice.";
            }

            $keys[$key] = true;
        }

        if ($problems !== []) {
            foreach ($problems as $problem) {
                $this->error($problem);
            }

            return self::FAILURE;
        }

        $created = 0;

        foreach ($entries as $entry) {
            $values = [
                'launched_on' => $entry['launched_on'],
                'launched_at' => $entry['launched_at'] ?? null,
                'type' => $entry['type'],
                'status' => $entry['status'],
                'launch_site' => $entry['launch_site'] ?? null,
                'landing_area' => $entry['landing_area'] ?? null,
                'missile_count' => $entry['missile_count'] ?? null,
                'distance_km' => $entry['distance_km'] ?? null,
                'altitude_km' => $entry['altitude_km'] ?? null,
                'excluded_from_counter' => $entry['excluded_from_counter'] ?? false,
                'notes' => $entry['notes'] ?? null,
                'sources' => $entry['sources'],
            ];

            $launch = LaunchEvent::updateOrCreate(['key' => $entry['key']], $values);
            $created += $launch->wasRecentlyCreated ? 1 : 0;
        }

        $this->info(count($entries).' launch(es) in the file, '.$created.' new.');

        return self::SUCCESS;
    }
}
