<?php

namespace App\Services;

use App\Models\NewsEvent;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class NewsEventGrouper
{
    public function group(Post $post): int
    {
        $date = $post->source_published_at ?? $post->published_at;
        if ($date === null || count($this->words($post->title)) < 5) {
            return 0;
        }

        $from = $date->copy()->subDays(2);
        $until = $date->copy()->addDays(2);

        return DB::transaction(function () use ($post, $from, $until): int {
            // Lock in ID order so concurrent scans see committed assignments.
            $nearby = Post::feed()->reorder()->orderBy('id')
                ->where('category_id', $post->category_id)
                ->where('language', $post->language)
                ->whereNotNull('source_id')
                ->where(fn (Builder $query) => $query
                    ->whereBetween('source_published_at', [$from, $until])
                    ->orWhere(fn (Builder $query) => $query
                        ->whereNull('source_published_at')
                        ->whereBetween('published_at', [$from, $until])))
                ->lockForUpdate()
                ->get();

            $current = $nearby->find($post->id);
            if ($current === null || $current->news_event_id !== null || $current->news_event_manual_override) {
                return 0;
            }

            $matches = $nearby->filter(fn (Post $candidate) => $candidate->source_id !== $current->source_id
                && ! $candidate->news_event_manual_override
                && $this->matches($current, $candidate));

            $eventIds = $matches->pluck('news_event_id')->filter()->unique();

            if ($eventIds->isNotEmpty()) {
                if ($eventIds->count() !== 1) {
                    return 0;
                }

                $event = NewsEvent::whereKey($eventIds->first())->where('is_automatic', true)->lockForUpdate()->first();
                if ($event === null) {
                    return 0;
                }

                // Compare with the whole group to avoid joining reports through a chain
                // of individually similar headlines about different events.
                $members = Post::feed()->where('news_event_id', $event->id)->get();
                $nearbyIds = $nearby->modelKeys();
                if ($members->contains(fn (Post $member) => ! in_array($member->id, $nearbyIds, true)
                    || ! $this->matches($current, $member))) {
                    return 0;
                }

                return $this->assign($current, $event);
            }

            $partner = $matches->first();
            if ($partner === null) {
                return 0;
            }

            $event = NewsEvent::create(['title' => $partner->title, 'is_automatic' => true]);

            return $this->assign($current, $event) + $this->assign($partner, $event);
        }, attempts: 3);
    }

    private function assign(Post $post, NewsEvent $event): int
    {
        return Post::whereKey($post->id)->update(['news_event_id' => $event->id]);
    }

    private function matches(Post $first, Post $second): bool
    {
        $firstTitle = $this->words($first->title);
        $secondTitle = $this->words($second->title);
        if (count($firstTitle) < 5 || count($secondTitle) < 5) {
            return false;
        }

        if ($firstTitle === $secondTitle) {
            return true;
        }

        $firstNumbers = array_values(array_filter($firstTitle, fn (string $word) => preg_match('/\p{N}/u', $word) === 1));
        $secondNumbers = array_values(array_filter($secondTitle, fn (string $word) => preg_match('/\p{N}/u', $word) === 1));

        if ($firstNumbers !== $secondNumbers || $this->overlap($firstTitle, $secondTitle) < 0.48) {
            return false;
        }

        // The same report can be phrased very differently or have a much shorter
        // summary at one outlet. Require substantial overlap in the shorter summary.
        $firstExcerpt = $this->excerptWords($first->excerpt ?? '');
        $secondExcerpt = $this->excerptWords($second->excerpt ?? '');
        $shared = count(array_intersect($firstExcerpt, $secondExcerpt));

        return $shared >= 8 && $shared >= 0.4 * min(count($firstExcerpt), count($secondExcerpt));
    }

    /** @return array<int, string> */
    private function excerptWords(string $excerpt): array
    {
        return array_unique(array_filter($this->words($excerpt), fn (string $word) => mb_strlen($word) >= 4));
    }

    /** @return list<string> */
    private function words(string $text): array
    {
        preg_match_all('/[\p{L}\p{M}\p{N}]+/u', mb_strtolower($text), $matches);

        return $matches[0];
    }

    /** @param list<string> $first
     * @param  list<string>  $second
     */
    private function overlap(array $first, array $second): float
    {
        $shared = array_intersect(array_unique($first), $second);
        $union = array_unique([...$first, ...$second]);

        return count($shared) / count($union);
    }
}
