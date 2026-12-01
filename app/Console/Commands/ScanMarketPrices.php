<?php

namespace App\Console\Commands;

use App\Markets\MarketPrices;
use App\Markets\PriceExtractor;
use App\Models\MarketPriceProposal;
use App\Models\Post;
use App\Models\Source;
use DateTimeImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Reads Daily NK's recent market reports (already imported by feeds:fetch) and proposes the prices
 * they mention. Nothing reaches the site until someone accepts it under "Market prices" in the
 * admin panel.
 */
class ScanMarketPrices extends Command
{
    protected $signature = 'market-prices:scan {--days=30 : How far back to look for reports}';

    protected $description = 'Propose black market prices from recent Daily NK market reports';

    /** Titles that announce a market report. */
    private const TITLE = '/\b(?:prices?|rice|corn|exchange rates?|won|dollar|yuan|markets?)\b/i';

    public function handle(PriceExtractor $extractor): int
    {
        $source = Source::where('slug', 'daily-nk')->first();

        if ($source === null) {
            $this->warn('There is no Daily NK source.');

            return self::SUCCESS;
        }

        $since = now()->subDays((int) $this->option('days'));
        $posts = Post::query()
            ->where('source_id', $source->id)
            ->where(fn ($query) => $query->where('source_published_at', '>=', $since)->orWhere('created_at', '>=', $since))
            ->get()
            ->filter(fn (Post $post) => preg_match(self::TITLE, (string) $post->title) === 1);

        $known = MarketPrices::current();
        $created = 0;

        foreach ($posts as $post) {
            $published = DateTimeImmutable::createFromInterface($post->source_published_at ?? $post->published_at ?? $post->created_at ?? now());

            foreach ($extractor->extract($this->textOf($post), $published) as $found) {
                if ($known->has($found['date'], $found['place'], $found['item'])) {
                    continue;
                }

                $previous = $known->last($found['place'], $found['item'], $found['date']);
                $flags = $found['flags'];

                if ($previous !== null && abs($found['price'] - $previous) / $previous * 100 >= MarketPriceProposal::BIG_CHANGE) {
                    $flags[] = 'big-change';
                }

                $proposal = MarketPriceProposal::firstOrCreate(
                    ['source_url' => (string) $post->original_url, 'date' => $found['date'], 'place' => $found['place'], 'item' => $found['item']],
                    [
                        'post_id' => $post->id,
                        'source_name' => $source->name,
                        'source_title' => (string) $post->title,
                        'price' => $found['price'],
                        'previous_price' => $previous,
                        'sentence' => $found['sentence'],
                        'flags' => $flags,
                    ],
                );

                $created += $proposal->wasRecentlyCreated ? 1 : 0;
            }
        }

        $this->info("{$created} new price(s) to review, from {$posts->count()} report(s).");

        return self::SUCCESS;
    }

    /** The article's text: the imported body when it is the whole article, otherwise its page. */
    private function textOf(Post $post): string
    {
        $body = strip_tags((string) $post->body);

        if (mb_strlen($body) >= 1500 || ! $post->original_url) {
            return $body;
        }

        try {
            $html = Http::timeout(20)->get($post->original_url)->throw()->body();
        } catch (Throwable $e) {
            report($e);

            return $body;
        }

        // The paragraphs of the page, without menus and scripts.
        preg_match_all('#<p\b[^>]*>(.*?)</p>#is', $html, $paragraphs);

        return implode(' ', array_map('strip_tags', $paragraphs[1]));
    }
}
