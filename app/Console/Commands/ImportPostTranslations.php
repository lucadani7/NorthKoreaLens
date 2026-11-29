<?php

namespace App\Console\Commands;

use App\Models\Post;
use Illuminate\Console\Command;
use JsonException;

/**
 * Loads translations of existing posts from a JSON file. Only the fields given are written, so a
 * translation can add an excerpt without touching its title.
 *
 * {"posts": [{"id": 12, "ro": {"title": "…", "excerpt": "…", "editorial_note": "…"}, "de": {…}}]}
 */
class ImportPostTranslations extends Command
{
    protected $signature = 'posts:import-translations
                            {file=storage/app/private/translations/import.json : Path to the JSON file}';

    protected $description = 'Import translations of existing posts (title, excerpt, editorial note)';

    public function handle(): int
    {
        $path = (string) $this->argument('file');

        if (! is_file($path)) {
            $this->error("No file at {$path}.");

            return self::FAILURE;
        }

        try {
            /** @var array{posts?: list<array<string, mixed>>} $data */
            $data = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            $this->error('The file is not valid JSON: '.$e->getMessage());

            return self::FAILURE;
        }

        $locales = array_keys(config('locales.supported'));
        $saved = 0;

        foreach ($data['posts'] ?? [] as $entry) {
            $id = $entry['id'] ?? null;
            $post = is_int($id) ? Post::query()->find($id) : null;

            if ($post === null) {
                $this->warn('Skipped an unknown post id: '.json_encode($entry['id'] ?? null));

                continue;
            }

            foreach ($locales as $locale) {
                $texts = $entry[$locale] ?? null;

                if ($locale === $post->language || ! is_array($texts)) {
                    continue;
                }

                $fields = array_filter(
                    array_intersect_key($texts, array_flip(['title', 'excerpt', 'editorial_note'])),
                    fn ($value) => is_string($value) && trim($value) !== '',
                );
                $fields = array_map('trim', $fields);
                $translation = $post->translations()->firstOrNew(['locale' => $locale]);

                if (! $translation->exists && blank($fields['title'] ?? null)) {
                    $this->warn("Post {$post->id}: a new {$locale} translation needs a title.");

                    continue;
                }

                $translation->fill($fields)->save();
                $saved++;
            }
        }

        $this->info("Saved {$saved} translation(s).");

        return self::SUCCESS;
    }
}
