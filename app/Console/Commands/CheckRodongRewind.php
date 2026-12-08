<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Services\RodongRewind;
use Illuminate\Console\Command;

class CheckRodongRewind extends Command
{
    protected $signature = 'rodong-rewind:check {--post= : Check only this post ID}';

    protected $description = 'Check original Rodong Sinmun articles for text changes';

    public function handle(RodongRewind $rewind): int
    {
        $posts = Post::forRodongRewind();
        if ($this->option('post') !== null) {
            $posts->whereKey($this->option('post'));
        }

        $succeeded = 0;
        $failed = 0;
        $skipped = 0;

        foreach ($posts->lazyById() as $post) {
            match ($rewind->check($post)) {
                true => $succeeded++,
                false => $failed++,
                null => $skipped++,
            };
        }

        $this->info("RodongRewind: {$succeeded} successful, {$failed} failed, {$skipped} skipped.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
