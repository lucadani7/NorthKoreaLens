<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PropagandaStatisticsController extends Controller
{
    private const PERIODS = [3, 6, 12, 24];

    public function __invoke(Request $request): Response
    {
        $period = $request->integer('months', 12);
        $period = in_array($period, self::PERIODS, true) ? $period : 12;
        $firstMonth = now()->startOfMonth()->subMonths($period - 1);

        $totals = array_fill_keys(array_keys(Post::PROPAGANDA_TECHNIQUES), 0);
        $months = [];
        for ($offset = 0; $offset < $period; $offset++) {
            $month = $firstMonth->copy()->addMonths($offset)->format('Y-m');
            $months[$month] = ['month' => $month, 'analyzed' => 0, 'counts' => $totals];
        }

        $excluded = 0;
        $posts = Post::feed()->reorder()
            ->whereHas('source', fn ($query) => $query->where('slug', 'rodong-sinmun'))
            ->where('published_at', '>=', $firstMonth)
            ->select(['id', 'published_at', 'propaganda_techniques', 'proposal_analyzed_at', 'proposal_reason', 'proposal_status', 'no_excerpt_reason'])
            ->lazyById();

        foreach ($posts as $post) {
            $techniques = $post->shownPropagandaTechniques();
            // The form can save an empty checkbox list without a review. A successful
            // analysis or an applied editorial decision distinguishes known empty results.
            $hasAnalysis = ($post->proposal_analyzed_at !== null && $post->proposal_reason !== 'text_not_found')
                || ($post->proposal_status === 'applied' && $post->no_excerpt_reason !== 'text_not_found');

            if ($techniques === [] && ! $hasAnalysis) {
                $excluded++;

                continue;
            }

            $month = $post->published_at?->format('Y-m');
            if ($month === null || ! isset($months[$month])) {
                continue;
            }

            $months[$month]['analyzed']++;
            foreach ($techniques as $technique) {
                $months[$month]['counts'][$technique]++;
                $totals[$technique]++;
            }
        }

        return Inertia::render('propaganda-statistics', [
            'activeCategory' => 'propaganda-statistics',
            'period' => $period,
            'periods' => self::PERIODS,
            'analyzed' => array_sum(array_column($months, 'analyzed')),
            'excluded' => $excluded,
            'counts' => $totals,
            'months' => array_values($months),
        ]);
    }
}
