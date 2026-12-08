<?php

namespace Tests\Feature;

use App\Http\Controllers\FeedController;
use App\Models\Category;
use App\Models\NewsEvent;
use App\Models\Post;
use App\Models\Source;
use App\Models\Topic;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FeedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
    }

    private function category(string $slug): Category
    {
        return Category::where('slug', $slug)->firstOrFail();
    }

    public function test_every_page_shares_the_sections_for_the_phone_menu(): void
    {
        $post = Post::factory()->for($this->category('analysis'))->create();

        $this->get(route('posts.show', $post))
            ->assertInertia(fn (Assert $page) => $page
                ->component('post')
                ->has('sections', 10)
                ->where('sections.0.slug', 'news')
            );
    }

    public function test_guests_can_see_the_feed(): void
    {
        $post = Post::factory()->for($this->category('news'))->create(['title' => 'Kim visits a shipyard']);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('feed')
                ->has('posts', 1)
                ->where('posts.0.id', $post->id)
                ->where('posts.0.title', 'Kim visits a shipyard')
                ->where('posts.0.isPropaganda', false)
                ->where('posts.0.category.slug', 'news')
                ->where('posts.0.source.name', $post->source->name)
                ->has('categories', 10)
                ->where('activeCategory', 'news')
            );
    }

    public function test_the_home_page_is_the_news_section(): void
    {
        $news = Post::factory()->for($this->category('news'))->create();
        Post::factory()->for($this->category('society-culture'))->create();

        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts', 1)
                ->where('posts.0.id', $news->id)
                ->where('activeCategory', 'news')
            );

        // One address for the News section.
        $this->get(route('home', ['category' => 'news', 'page' => 2]))
            ->assertRedirect(route('home', ['page' => 2]));
    }

    public function test_the_feed_is_paginated(): void
    {
        Post::factory()->count(FeedController::PER_PAGE + 5)->for($this->category('news'))->create();

        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts', FeedController::PER_PAGE)
                ->where('pagination.currentPage', 1)
                ->where('pagination.lastPage', 2)
                ->where('pagination.total', FeedController::PER_PAGE + 5)
                ->where('pagination.previousPageUrl', null)
            );

        $this->get(route('home', ['page' => 2]))
            ->assertInertia(fn (Assert $page) => $page->has('posts', 5));
    }

    public function test_news_event_stays_together_in_the_feed_and_only_shows_published_articles(): void
    {
        $news = $this->category('news');
        $event = NewsEvent::create(['title' => 'Shipyard visit']);
        $older = Post::factory()->for($news)->for($event)->create(['published_at' => now()->subDays(2)]);
        Post::factory()->count(FeedController::PER_PAGE)->for($news)->create(['published_at' => now()->subDay()]);
        $newest = Post::factory()->for($news)->for($event)->create(['published_at' => now()->subHour()]);
        Post::factory()->unpublished()->for($news)->for($event)->create();
        Post::factory()->for($news)->for($event)->create(['published_at' => now()->addDay()]);
        Post::factory()->for($news)->for($event)->create()->delete();

        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
            ->has('posts', FeedController::PER_PAGE)
            ->where('pagination.total', FeedController::PER_PAGE + 1)
            ->where('posts.0.id', $newest->id)
            ->has('events', 1)
            ->where('events.0.title', $event->title)
            ->has('events.0.posts', 2)
            ->where('events.0.posts.0.id', $newest->id)
            ->where('events.0.posts.0.source.name', $newest->source->name)
            ->where('events.0.posts.1.id', $older->id)
            ->where('events.0.posts.1.source.name', $older->source->name)
        );

        $this->get(route('home', ['page' => 2]))->assertInertia(fn (Assert $page) => $page
            ->has('posts', 1)
            ->has('events', 0)
        );

        $newest->update(['category_id' => $this->category('analysis')->id]);
        $this->assertNull($newest->refresh()->news_event_id);
        $this->get(route('home', ['category' => 'analysis']))->assertInertia(fn (Assert $page) => $page
            ->where('posts.0.id', $newest->id)
            ->has('events', 0)
        );
    }

    public function test_news_since_a_visit_uses_publication_date_through_pagination_and_topics(): void
    {
        $news = $this->category('news');
        $cutoff = now()->subDay()->startOfSecond();
        $topic = Topic::create(['slug' => 'history', 'sort_order' => 1]);
        $event = NewsEvent::create(['title' => 'Shipyard visit']);
        Post::factory()->for($news)->for($event)->hasAttached($topic)
            ->create(['published_at' => $cutoff]);
        $recent = Post::factory()->for($news)->for($event)->hasAttached($topic)
            ->create(['published_at' => $cutoff->copy()->addHour(), 'source_published_at' => $cutoff->copy()->subWeek()]);
        Post::factory()->count(FeedController::PER_PAGE)->for($news)
            ->create(['published_at' => $cutoff->copy()->addMinutes(30)]);
        $analysis = Post::factory()->for($this->category('analysis'))->create(['published_at' => $cutoff]);
        $since = $cutoff->timestamp;

        $this->get(route('home', ['since' => $since]))->assertInertia(fn (Assert $page) => $page
            ->where('activeSince', $since)
            ->where('pagination.total', FeedController::PER_PAGE + 1)
            ->where('posts.0.id', $recent->id)
            ->has('events.0.posts', 1)
            ->where('pagination.nextPageUrl', fn (string $url) => str_contains($url, "since={$since}"))
        );

        $this->get(route('home', ['since' => $since, 'page' => 2]))->assertInertia(fn (Assert $page) => $page
            ->has('posts', 1)
            ->where('activeSince', $since)
        );

        $this->get(route('home', ['since' => $since, 'topic' => $topic->slug]))->assertInertia(fn (Assert $page) => $page
            ->has('posts', 1)
            ->where('posts.0.id', $recent->id)
            ->where('activeSince', $since)
        );

        $this->get(route('home', ['since' => $since, 'category' => 'analysis']))->assertInertia(fn (Assert $page) => $page
            ->where('activeSince', null)
            ->where('posts.0.id', $analysis->id)
        );

        $this->get(route('home', ['since' => ['invalid']]))->assertInertia(fn (Assert $page) => $page
            ->where('activeSince', null)
        );
    }

    public function test_the_feed_can_be_filtered_by_category(): void
    {
        Post::factory()->for($this->category('news'))->create();
        $analysis = Post::factory()->for($this->category('analysis'))->create();

        $this->get(route('home', ['category' => 'analysis']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts', 1)
                ->where('posts.0.id', $analysis->id)
                ->where('activeCategory', 'analysis')
            );
    }

    public function test_the_propaganda_filter_includes_state_media_in_any_category(): void
    {
        Post::factory()->for($this->category('news'))->create();
        $stateMedia = Post::factory()
            ->for($this->category('news'))
            ->for(Source::factory()->stateMedia())
            ->create();

        $this->get(route('home', ['category' => 'propaganda']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts', 1)
                ->where('posts.0.id', $stateMedia->id)
                ->where('posts.0.isPropaganda', true)
                ->where('posts.0.source.type', 'state_media')
            );
    }

    public function test_one_state_media_outlet_is_a_subsection_of_propaganda(): void
    {
        $rodong = Source::factory()->stateMedia()->create(['slug' => 'rodong-sinmun']);
        $other = Source::factory()->stateMedia()->create(['slug' => 'another-outlet']);
        $fromRodong = Post::factory()->for($this->category('news'))->for($rodong)->create();
        Post::factory()->for($this->category('news'))->for($other)->create();

        $this->get(route('home', ['category' => 'propaganda', 'source' => 'rodong-sinmun']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts', 1)
                ->where('posts.0.id', $fromRodong->id)
                ->where('activeSource', 'rodong-sinmun')
            );

        $this->get(route('home', ['category' => 'propaganda', 'source' => 'nobody']))->assertNotFound();
        $this->get(route('home', ['category' => 'analysis', 'source' => 'rodong-sinmun']))->assertNotFound();
    }

    public function test_unpublished_posts_are_hidden(): void
    {
        Post::factory()->unpublished()->for($this->category('news'))->create();

        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page->has('posts', 0));
    }

    public function test_an_unknown_category_returns_404(): void
    {
        $this->get(route('home', ['category' => 'does-not-exist']))->assertNotFound();
    }

    public function test_merged_sections_redirect_to_society_and_culture(): void
    {
        foreach (Category::MERGED_SECTION_SLUGS as $slug) {
            $this->get(route('home', ['category' => $slug]))
                ->assertRedirect(route('home', ['category' => Category::SOCIETY_CULTURE]));
        }
    }

    public function test_category_names_follow_the_visitor_language(): void
    {
        // The SetLocale middleware picks the language per request, so the test sends it like a browser would.
        $this->get(route('home', ['locale' => 'ro']))
            ->assertInertia(fn (Assert $page) => $page->where('categories.0.name', 'Știri'));
    }

    public function test_posts_published_at_the_same_time_never_appear_on_two_pages(): void
    {
        Post::factory()->count(FeedController::PER_PAGE + 5)
            ->for($this->category('news'))
            ->create(['published_at' => now()->subHour()->startOfMinute()]);

        $ids = fn (int $page) => collect($this->get(route('home', ['page' => $page]))
            ->viewData('page')['props']['posts'])->pluck('id');

        $first = $ids(1);
        $second = $ids(2);

        $this->assertCount(FeedController::PER_PAGE, $first);
        $this->assertCount(5, $second);
        $this->assertEmpty($first->intersect($second));
    }
}
