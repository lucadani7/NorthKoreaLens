<?php

namespace App\Console\Commands;

use App\Jobs\AnalyzeStateMediaPost;
use App\Models\Post;
use Illuminate\Console\Command;

class UnspinPosts extends Command
{
    protected $signature = 'posts:unspin
                            {--post= : Only this post id}
                            {--limit=25 : How many posts without a proposal to send}
                            {--pending : Analyse again the proposals still waiting for review}
                            {--force : Analyse again, even posts whose proposal was applied or rejected}';

    protected $description = 'Send Rodong Sinmun posts to the Unspun service, e.g. the ones imported before it existed';

    public function handle(): int
    {
        if (blank(config('services.unspun.url'))) {
            $this->error('UNSPUN_URL is not set.');

            return self::FAILURE;
        }

        $force = (bool) $this->option('force');

        $query = Post::query()
            ->whereHas('source', fn ($source) => $source->where('feed_format', 'rodong'))
            ->whereNotNull('original_url');

        if ($this->option('post') !== null) {
            $query->whereKey((int) $this->option('post'));
        } elseif ($this->option('pending')) {
            $query->where('proposal_status', 'pending');
        } elseif (! $force) {
            // Posts never analysed, and posts still waiting for their text because the site did not load.
            $query->where(fn ($query) => $query->whereNull('proposal_status')->orWhere('no_excerpt_reason', 'text_not_found'));
        }

        $posts = $query->latest('id')->limit(max(1, (int) $this->option('limit')))->get();

        foreach ($posts as $post) {
            AnalyzeStateMediaPost::dispatch($post, $force);
        }

        $this->info("Queued {$posts->count()} post(s) for the Unspun service.");

        return self::SUCCESS;
    }
}
