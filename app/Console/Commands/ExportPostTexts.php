<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Models\PostTranslation;
use Illuminate\Console\Command;

/**
 * Writes the English title, excerpt and editorial note of Rodong Sinmun posts to a JSON file, for
 * a person to translate. posts:import-translations loads the file back.
 *
 * {"posts": [{"id": 12, "en": {"title": "…", "excerpt": "…", "editorial_note": "…"},
 *   "missing": ["ro", "de", …]}]}
 */
class ExportPostTexts extends Command
{
    protected $signature = 'posts:export-texts
                            {file=storage/app/private/translations/export.json : Where to write the file}
                            {--all : Also posts already translated into every language}';

    protected $description = 'Export the texts of Rodong Sinmun posts that still need translations';

    public function handle(): int
    {
        $locales = array_keys(config('locales.supported'));
        $entries = [];

        $posts = Post::query()
            ->whereHas('source', fn ($source) => $source->where('feed_format', 'rodong'))
            ->with('translations')
            ->oldest('id')
            ->get();

        foreach ($posts as $post) {
            $missing = array_values(array_filter(
                array_diff($locales, [$post->language]),
                fn (int|string $locale) => $this->needsTranslation($post, $post->translationFor((string) $locale)),
            ));

            if ($missing === [] && ! $this->option('all')) {
                continue;
            }

            $entries[] = [
                'id' => $post->id,
                'en' => [
                    'title' => $post->title,
                    'excerpt' => $post->excerpt,
                    'editorial_note' => $post->editorial_note,
                ],
                'missing' => $missing,
            ];
        }

        $path = (string) $this->argument('file');

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, json_encode(['posts' => $entries], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");

        $this->info('Exported '.count($entries)." post(s) to {$path}.");

        return self::SUCCESS;
    }

    /** A translation is missing, or lacks a text the post has. */
    private function needsTranslation(Post $post, ?PostTranslation $translation): bool
    {
        if ($translation === null) {
            return true;
        }

        foreach (['excerpt', 'editorial_note'] as $field) {
            if (filled($post->{$field}) && blank($translation->{$field})) {
                return true;
            }
        }

        return false;
    }
}
