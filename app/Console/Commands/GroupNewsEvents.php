<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Post;
use App\Services\NewsEventGrouper;
use Illuminate\Console\Command;

class GroupNewsEvents extends Command
{
    protected $signature = 'news:group-events {--recent : Scan articles published or imported in the last seven days}';

    protected $description = 'Group closely matching published news articles from different sources';

    public function handle(NewsEventGrouper $grouper): int
    {
        $category = Category::where('slug', Category::DEFAULT)->first();

        if ($category === null) {
            return self::SUCCESS;
        }

        $posts = Post::feed()->reorder()
            ->whereBelongsTo($category)
            ->whereNotNull('source_id')
            ->whereNull('news_event_id')
            ->where('news_event_manual_override', false);

        if ($this->option('recent')) {
            $since = now()->subDays(7);
            $posts->where(fn ($query) => $query->where('published_at', '>=', $since)
                ->orWhere('created_at', '>=', $since));
        }

        $grouped = 0;
        foreach ($posts->lazyById(200) as $post) {
            $grouped += $grouper->group($post);
        }

        $this->info("Grouped {$grouped} articles.");

        return self::SUCCESS;
    }
}
