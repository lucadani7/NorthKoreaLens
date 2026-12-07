<?php

namespace App\Assistant;

use App\Links\LinkResult;
use App\Models\LaunchEvent;
use App\Models\LinkCheck;
use App\Models\MarketPriceProposal;
use App\Models\Post;
use App\Models\Source;
use Throwable;

/**
 * What the admin assistant can look at. Every tool only reads; nothing here changes the site.
 */
class AssistantTools
{
    private const MAX_ROWS = 25;

    /**
     * The tool descriptions sent to the model.
     *
     * @return list<array<string, mixed>>
     */
    public function definitions(): array
    {
        return [
            [
                'name' => 'site_overview',
                'description' => 'Counts for the whole site: published posts, drafts, posts of the last 7 days, active sources, proposals waiting for a decision, launches and links with a problem.',
                'input_schema' => ['type' => 'object', 'properties' => new \stdClass],
            ],
            [
                'name' => 'link_problems',
                'description' => 'External links found by the weekly link check. By default only the dead and unreachable ones. Each row says where the link is used.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'status' => ['type' => 'string', 'enum' => ['dead', 'unreachable', 'blocked', 'moved', 'ok'], 'description' => 'Only links with this status'],
                        'limit' => ['type' => 'integer', 'description' => 'At most this many rows (up to '.self::MAX_ROWS.')'],
                    ],
                ],
            ],
            [
                'name' => 'sources_status',
                'description' => 'The active sources with the time of their last fetch, and whether a fetch is overdue (more than twice the interval).',
                'input_schema' => ['type' => 'object', 'properties' => new \stdClass],
            ],
            [
                'name' => 'find_posts',
                'description' => 'Search posts by words in the title, newest first. Can look only at drafts (not published yet).',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'Words that must appear in the title'],
                        'drafts_only' => ['type' => 'boolean'],
                        'limit' => ['type' => 'integer', 'description' => 'At most this many rows (up to '.self::MAX_ROWS.')'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Runs one tool and returns its result as JSON text for the model.
     *
     * @param  array<mixed>  $input
     */
    public function run(string $name, array $input): string
    {
        try {
            $result = match ($name) {
                'site_overview' => $this->siteOverview(),
                'link_problems' => $this->linkProblems($input),
                'sources_status' => $this->sourcesStatus(),
                'find_posts' => $this->findPosts($input),
                default => ['error' => "Unknown tool {$name}"],
            };
        } catch (Throwable $e) {
            report($e);
            $result = ['error' => 'The tool failed: '.$e->getMessage()];
        }

        return (string) json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @return array<string, int> */
    private function siteOverview(): array
    {
        $published = fn () => Post::query()->whereNotNull('published_at')->where('published_at', '<=', now());

        return [
            'published_posts' => $published()->count(),
            'published_last_7_days' => $published()->where('published_at', '>=', now()->subDays(7))->count(),
            'drafts' => Post::query()->whereNull('published_at')->count(),
            'active_sources' => Source::query()->where('is_active', true)->count(),
            'excerpt_proposals_waiting' => Post::query()->where('proposal_status', 'pending')->count(),
            'price_proposals_waiting' => MarketPriceProposal::query()->where('status', MarketPriceProposal::PENDING)->count(),
            'launches' => LaunchEvent::query()->count(),
            'dead_or_unreachable_links' => LinkCheck::query()->whereIn('status', [LinkResult::DEAD, LinkResult::UNREACHABLE])->count(),
        ];
    }

    /**
     * @param  array<mixed>  $input
     * @return array<string, mixed>
     */
    private function linkProblems(array $input): array
    {
        $status = is_string($input['status'] ?? null) ? $input['status'] : null;

        $links = LinkCheck::query()
            ->when(
                $status !== null,
                fn ($query) => $query->where('status', $status),
                fn ($query) => $query->whereIn('status', [LinkResult::DEAD, LinkResult::UNREACHABLE]),
            )
            ->orderByDesc('failures')
            ->orderBy('url')
            ->limit($this->limit($input))
            ->get();

        return [
            'links' => $links->map(fn (LinkCheck $link) => [
                'url' => $link->url,
                'status' => $link->status,
                'http_status' => $link->http_status,
                'moved_to' => $link->final_url,
                'failed_runs_in_a_row' => $link->failures,
                'failing_since' => $link->failing_since?->toDateString(),
                'used_in' => $link->used_in,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function sourcesStatus(): array
    {
        $sources = Source::query()->where('is_active', true)->orderBy('name')->limit(100)->get();

        return [
            'sources' => $sources->map(fn (Source $source) => [
                'name' => $source->name,
                'type' => $source->type->value,
                'fetch_every_hours' => $source->fetch_every_hours,
                'last_fetched_at' => $source->last_fetched_at?->toIso8601String(),
                'overdue' => $source->last_fetched_at === null
                    || $source->last_fetched_at->lt(now()->subHours($source->fetch_every_hours * 2)),
            ])->all(),
        ];
    }

    /**
     * @param  array<mixed>  $input
     * @return array<string, mixed>
     */
    private function findPosts(array $input): array
    {
        $words = is_string($input['query'] ?? null) ? mb_strtolower(trim($input['query'])) : '';

        $posts = Post::query()
            ->with('source:id,name')
            ->when($words !== '', fn ($query) => $query->whereRaw('LOWER(title) LIKE ?', ['%'.$words.'%']))
            ->when(($input['drafts_only'] ?? false) === true, fn ($query) => $query->whereNull('published_at'))
            ->orderByDesc('id')
            ->limit($this->limit($input))
            ->get();

        return [
            'posts' => $posts->map(fn (Post $post) => [
                'id' => $post->id,
                'title' => $post->title,
                'source' => $post->source?->name,
                'language' => $post->language,
                'published_at' => $post->published_at?->toIso8601String(),
                'original_url' => $post->original_url,
            ])->all(),
        ];
    }

    /** @param  array<mixed>  $input */
    private function limit(array $input): int
    {
        $limit = is_int($input['limit'] ?? null) ? $input['limit'] : 10;

        return max(1, min(self::MAX_ROWS, $limit));
    }
}
