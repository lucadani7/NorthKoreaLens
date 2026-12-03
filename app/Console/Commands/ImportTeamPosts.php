<?php

namespace App\Console\Commands;

use App\Editorial\PostLinter;
use App\Models\Category;
use App\Models\Post;
use App\Models\Topic;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use JsonException;

/**
 * Loads team posts (e.g. a batch of society and culture posts) from a JSON file, in every language at once.
 * New posts are drafts; running it again updates their text but never publishes or unpublishes.
 *
 * {"posts": [{"key": "seoul-first-capital", "category": "society-culture", "topics": ["history"], "original_url": null,
 *   "image": {"src": "/images/curiosities/seoul.jpg", "credit": "Photo: …, CC BY-SA 4.0, via Wikimedia Commons"},
 *   "en": {"title": "…", "excerpt": "…", "body": "…", "editorial_note": "Sources: …"},
 *   "ro": {"title": "…", …}, …}]}
 */
class ImportTeamPosts extends Command
{
    protected $signature = 'posts:import
        {file : Path to the JSON file}
        {--skip-lint : Import even when the editorial checker finds errors}';

    protected $description = 'Import team posts (such as society and culture posts) in every language, as drafts';

    public function handle(PostLinter $linter): int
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

        // The editorial rules (config/editorial.php) are checked first: one error and nothing is imported.
        $failed = false;

        foreach ($data['posts'] ?? [] as $entry) {
            $violations = $linter->lint($entry);
            LintTeamPosts::report($this, (string) ($entry['key'] ?? '?'), $violations);
            $failed = $failed || PostLinter::hasErrors($violations);
        }

        if ($failed && ! $this->option('skip-lint')) {
            $this->error('Nothing was imported: fix the errors above (php artisan posts:lint) or use --skip-lint.');

            return self::FAILURE;
        }

        $locales = array_keys(config('locales.supported'));
        $created = 0;
        $updated = 0;

        foreach ($data['posts'] ?? [] as $entry) {
            $key = $entry['key'] ?? null;
            $english = $entry['en'] ?? null;
            $categorySlug = is_string($entry['category'] ?? null)
                ? Category::canonicalSectionSlug($entry['category'])
                : '';
            $category = Category::where('slug', $categorySlug)->first();

            if (! is_string($key) || ! is_array($english) || blank($english['title'] ?? null) || $category === null) {
                $this->warn('Skipped an entry without a key, a known category or an English title.');

                continue;
            }

            DB::transaction(function () use ($entry, $key, $english, $category, $locales, &$created, &$updated) {
                $post = Post::withTrashed()->firstOrNew(['source_id' => null, 'guid' => "nklens:{$key}"]);
                $post->exists ? $updated++ : $created++;

                $post->fill([
                    'category_id' => $category->id,
                    'title' => $english['title'],
                    // Set when the title stays the same in every language, so the audio reads it in that language.
                    'title_language' => $entry['title_language'] ?? null,
                    'excerpt' => $english['excerpt'] ?? null,
                    'body' => $english['body'] ?? null,
                    'editorial_note' => $english['editorial_note'] ?? null,
                    // A verse or quote shown above the text, the same in every language.
                    'epigraph' => $entry['epigraph'] ?? null,
                    // The language it is written in, so the audio reads it with the right voice.
                    'epigraph_language' => $entry['epigraph_language'] ?? null,
                    // Quotes vulgar language: a warning is shown and read before the text.
                    'strong_language' => (bool) ($entry['strong_language'] ?? false),
                    'language' => 'en',
                    // A YouTube link here is played on the post page.
                    'original_url' => $entry['original_url'] ?? null,
                ]);

                // Only freely licensed photos, stored under public/images and credited under them.
                // An entry without "image" leaves the post's image as it is; "image": null removes it.
                if (array_key_exists('image', $entry)) {
                    $image = is_array($entry['image']) ? $entry['image'] : [];
                    $post->image_url = is_string($image['src'] ?? null) ? $image['src'] : null;
                    $post->image_credit = is_string($image['credit'] ?? null) ? $image['credit'] : null;
                }

                $post->save();

                $topics = Topic::whereIn('slug', (array) ($entry['topics'] ?? []))->pluck('id');
                $post->topics()->sync($topics);

                foreach ($locales as $locale) {
                    $text = $entry[$locale] ?? null;

                    if ($locale === 'en' || ! is_array($text) || blank($text['title'] ?? null)) {
                        continue;
                    }

                    $post->translations()->updateOrCreate(['locale' => $locale], [
                        'title' => $text['title'],
                        'excerpt' => $text['excerpt'] ?? null,
                        'body' => $text['body'] ?? null,
                        'editorial_note' => $text['editorial_note'] ?? null,
                    ]);
                }
            });
        }

        $this->info("{$created} new drafts, {$updated} updated. Review and publish them in /admin.");

        return self::SUCCESS;
    }
}
