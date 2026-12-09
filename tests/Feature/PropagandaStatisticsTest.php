<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Source;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PropagandaStatisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_statistics_count_distinct_saved_techniques_and_update_with_publication(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 8)->startOfDay());
        $rodong = Source::factory()->stateMedia()->create(['slug' => 'rodong-sinmun']);
        $post = Post::factory()->for($rodong)->create([
            'published_at' => now()->subMonths(2),
            'propaganda_techniques' => ['enemy_image', 'triumphalism', 'enemy_image', 'personality_cult'],
        ]);
        $none = Post::factory()->for($rodong)->create(['published_at' => now()->subMonths(2)]);
        $none->forceFill(['proposal_analyzed_at' => now(), 'proposal_status' => 'unchanged'])->save();
        Post::factory()->for($rodong)->create(['published_at' => now()->subMonths(2), 'propaganda_techniques' => []]);
        $failed = Post::factory()->for($rodong)->create(['published_at' => now()->subMonths(2)]);
        $failed->forceFill(['proposal_analyzed_at' => now(), 'proposal_reason' => 'text_not_found'])->save();
        Post::factory()->create(['published_at' => now()->subMonths(2), 'propaganda_techniques' => ['enemy_image']]);
        $draft = Post::factory()->for($rodong)->create(['published_at' => null, 'propaganda_techniques' => ['enemy_image']]);
        Post::factory()->for($rodong)->create(['published_at' => now()->addDay(), 'propaganda_techniques' => ['enemy_image']]);

        $url = route('propaganda.statistics', ['locale' => 'ro', 'months' => 3]);
        $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('propaganda-statistics')
            ->where('activeCategory', 'propaganda-statistics')
            ->where('translations.Propaganda statistics', 'Statistici de propagandă')
            ->where('analyzed', 2)
            ->where('excluded', 2)
            ->where('counts.enemy_image', 1)
            ->where('counts.triumphalism', 1)
            ->where('counts.personality_cult', 1)
            ->has('months', 3)
            ->where('months.0.month', '2026-10')
            ->where('months.0.analyzed', 2)
            ->where('months.0.counts.enemy_image', 1)
            ->where('months.1.analyzed', 0)
        );

        foreach (['enemy_image', 'triumphalism', 'personality_cult'] as $technique) {
            $this->get($url.'&technique='.$technique)->assertInertia(fn (Assert $page) => $page
                ->where('period', 3)
                ->where('examples.technique', $technique)
                ->where('examples.pagination.total', 1)
                ->has('examples.posts', 1)
                ->where('examples.posts.0.id', $post->id));
        }

        $post->update(['propaganda_techniques' => ['triumphalism']]);
        $draft->update(['published_at' => now()]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('analyzed', 3)
            ->where('months.0.counts.enemy_image', 0)
            ->where('months.2.counts.enemy_image', 1)
        );

        $draft->delete();
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('analyzed', 2)
            ->where('counts.enemy_image', 0)
        );
    }

    public function test_technique_examples_keep_the_period_and_technique_on_every_page(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 8)->startOfDay());
        $rodong = Source::factory()->stateMedia()->create(['slug' => Source::RODONG_SINMUN]);
        $posts = Post::factory()->count(21)->for($rodong)->create([
            'published_at' => now()->startOfMonth()->subMonths(5),
            'propaganda_techniques' => ['enemy_image'],
        ]);
        Post::factory()->for($rodong)->create([
            'published_at' => now()->startOfMonth()->subMonths(5)->subSecond(),
            'propaganda_techniques' => ['enemy_image'],
        ]);
        $withdrawn = Post::factory()->for($rodong)->create([
            'published_at' => now()->subDay(),
            'propaganda_techniques' => ['enemy_image'],
        ]);
        $withdrawn->delete();

        $statistics = route('propaganda.statistics', ['locale' => 'ro', 'months' => 6]);
        $this->get($statistics)->assertInertia(fn (Assert $page) => $page->where('counts.enemy_image', 21));
        $url = $statistics.'&technique=enemy_image';
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('examples.pagination.total', 21)
            ->where('examples.pagination.nextPageUrl', $url.'&page=2')
            ->has('examples.posts', 20));
        $this->get($url.'&page=2')->assertInertia(fn (Assert $page) => $page
            ->where('period', 6)
            ->where('examples.technique', 'enemy_image')
            ->where('examples.pagination.previousPageUrl', $url.'&page=1')
            ->where('examples.posts.0.id', $posts->first()->id));
        $this->get($statistics.'&technique=unknown')->assertNotFound();
    }

    public function test_empty_period_has_months_with_no_analyzed_posts(): void
    {
        $this->get(route('propaganda.statistics', ['months' => 6]))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('period', 6)
            ->where('analyzed', 0)
            ->has('months', 6)
            ->where('months.5.analyzed', 0)
            );
    }
}
