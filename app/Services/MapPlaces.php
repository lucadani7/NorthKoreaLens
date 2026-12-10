<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Post;
use App\Models\PostPlace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class MapPlaces
{
    /** @return array<string, string> */
    public static function names(): array
    {
        return array_column(self::catalog(), 'name', 'id');
    }

    /** @return list<array{id: string, name: string, aliases: list<string>}> */
    private static function catalog(): array
    {
        static $places = null;

        return $places ??= File::json(resource_path('data/map-places.json'), JSON_THROW_ON_ERROR);
    }

    public function refreshSuggestions(Post $post): void
    {
        DB::transaction(function () use ($post): void {
            $current = Post::query()->lockForUpdate()->find($post->id);
            if ($current === null) {
                return;
            }

            $suggestions = $current->category->slug === Category::DEFAULT ? $this->detect($current) : [];
            $current->mapPlaces()->where('status', PostPlace::PENDING)
                ->whereNotIn('place', array_keys($suggestions))->delete();

            foreach ($suggestions as $place => $snippet) {
                PostPlace::upsert([
                    'post_id' => $current->id,
                    'place' => $place,
                    'status' => PostPlace::PENDING,
                    'snippet' => $snippet,
                ], ['post_id', 'place'], ['snippet']);
            }
        });
    }

    /** @return array<string, string> */
    private function detect(Post $post): array
    {
        $text = implode("\n", [$post->title, $post->excerpt, $post->body]);
        $text = (string) preg_replace('~</?(?:p|div|li|br|h[1-6])\b[^>]*>~i', ' ', $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        $suggestions = [];

        foreach (self::catalog() as $place) {
            $aliases = array_map(function (string $alias): string {
                $literal = preg_quote($alias, '~');

                // Korean particles attach to names without a space.
                return preg_match('/\p{Hangul}$/u', $alias)
                    ? $literal.'(?:에서는|에서도|에서|으로|에는|까지|부터|은|는|이|가|을|를|에|의|로|과|와|도)?'
                    : $literal;
            }, [$place['name'], ...$place['aliases']]);
            if (preg_match('~(?<![\p{L}\p{M}\p{N}])(?:'.implode('|', $aliases).')(?![\p{L}\p{M}\p{N}])~iu', $text, $match, PREG_OFFSET_CAPTURE) !== 1) {
                continue;
            }

            [$name, $byteOffset] = $match[0];
            $offset = mb_strlen(substr($text, 0, $byteOffset));
            $start = max(0, $offset - 55);
            $end = $offset + mb_strlen($name) + 70;
            $suggestions[$place['id']] = ($start > 0 ? '…' : '')
                .trim(mb_substr($text, $start, $end - $start))
                .($end < mb_strlen($text) ? '…' : '');
        }

        return $suggestions;
    }
}
