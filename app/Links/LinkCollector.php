<?php

namespace App\Links;

use App\Models\LinkCheck;
use App\Models\Post;
use App\Models\Source;
use Illuminate\Support\Facades\File;

/**
 * Finds the external addresses the site points to: in the files the team writes (posts, launches,
 * calendar, glossary), in the pages, in the websites of the sources and in the "original article"
 * link of posts. Each address comes with the places that use it.
 */
class LinkCollector
{
    /** Places listed for one address; more would only make the report long. */
    private const PLACES = 5;

    /** @return array<string, list<string>> */
    public function data(): array
    {
        $links = [];

        foreach (File::allFiles(base_path('database/data')) as $file) {
            if ($file->getExtension() !== 'json') {
                continue;
            }

            $decoded = json_decode((string) file_get_contents($file->getPathname()), true);

            foreach (self::inJson($decoded) as $url) {
                $this->add($links, $url, 'database/data/'.str_replace('\\', '/', $file->getRelativePathname()));
            }
        }

        return $links;
    }

    /** @return array<string, list<string>> */
    public function pages(): array
    {
        $links = [];

        foreach (File::allFiles(resource_path('content')) as $file) {
            if ($file->getExtension() !== 'md') {
                continue;
            }

            foreach (self::inMarkdown((string) file_get_contents($file->getPathname())) as $url) {
                $this->add($links, $url, 'resources/content/'.str_replace('\\', '/', $file->getRelativePathname()));
            }
        }

        return $links;
    }

    /** @return array<string, list<string>> */
    public function sources(): array
    {
        $links = [];

        foreach (Source::where('is_active', true)->get(['id', 'name', 'website_url']) as $source) {
            $this->add($links, (string) $source->website_url, "source {$source->name}");
        }

        return $links;
    }

    /**
     * The "original article" links of published posts: the ones that have not been checked for the longest
     * time first, so that every link gets its turn over the weeks.
     *
     * @return array<string, list<string>>
     */
    public function posts(int $limit): array
    {
        if ($limit <= 0) {
            return [];
        }

        $candidates = [];

        foreach (Post::query()->whereNotNull('published_at')->whereNotNull('original_url')->select(['id', 'original_url'])->cursor() as $post) {
            $url = self::clean((string) $post->original_url);

            if (self::checkable($url)) {
                $candidates[LinkCheck::hash($url)] ??= ['url' => $url, 'place' => "post #{$post->id}"];
            }
        }

        $checked = [];

        foreach (array_chunk(array_keys($candidates), 1000) as $hashes) {
            $checked += LinkCheck::whereIn('url_hash', $hashes)->pluck('checked_at', 'url_hash')->all();
        }

        // Never checked: first. Then the oldest check.
        uksort($candidates, fn (string $a, string $b) => ($checked[$a] ?? null) <=> ($checked[$b] ?? null));

        $links = [];

        foreach (array_slice($candidates, 0, $limit) as $candidate) {
            $links[$candidate['url']] = [$candidate['place']];
        }

        return $links;
    }

    /**
     * Every address in a decoded JSON file: a string that is one, or a Markdown link or <address> in a text.
     *
     * @return list<string>
     */
    public static function inJson(mixed $value): array
    {
        if (is_array($value)) {
            $urls = [];

            foreach ($value as $item) {
                array_push($urls, ...self::inJson($item));
            }

            return $urls;
        }

        if (! is_string($value)) {
            return [];
        }

        if (preg_match('~^https?://\S+$~', $value) === 1) {
            return [$value];
        }

        return self::inMarkdown($value);
    }

    /** @return list<string> */
    public static function inMarkdown(string $text): array
    {
        preg_match_all('~\]\((https?://[^)\s]+)\)|<(https?://[^>\s]+)>~', $text, $matches);

        return array_values(array_filter([...$matches[1], ...$matches[2]]));
    }

    /** The address without its #fragment, which a site never sees. */
    public static function clean(string $url): string
    {
        return rtrim(explode('#', trim($url), 2)[0]);
    }

    /** Only web addresses of the outside world. A site under .kp is never visited. */
    public static function checkable(string $url): bool
    {
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true) || $host === '') {
            return false;
        }

        return $host !== 'kp'
            && ! str_ends_with($host, '.kp')
            && ! in_array($host, (array) config('links.skip_hosts'), true);
    }

    /** @param array<string, list<string>> $links */
    private function add(array &$links, string $url, string $place): void
    {
        $url = self::clean($url);

        if (! self::checkable($url)) {
            return;
        }

        $places = $links[$url] ?? [];

        if (! in_array($place, $places, true) && count($places) < self::PLACES) {
            $places[] = $place;
        }

        $links[$url] = $places;
    }
}
