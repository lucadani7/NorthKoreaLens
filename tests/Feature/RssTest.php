<?php

namespace Tests\Feature;

use App\Enums\SourceType;
use App\Models\Category;
use App\Models\Post;
use App\Models\Source;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RssTest extends TestCase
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

    public function test_the_feed_lists_the_newest_published_posts_with_links_to_our_pages(): void
    {
        $category = $this->category('news');
        $old = Post::factory()->for($category)->create(['title' => 'Older story', 'published_at' => now()->subDays(2)]);
        $new = Post::factory()->for($category)->create(['title' => 'Newer story', 'published_at' => now()->subHour()]);
        Post::factory()->for($category)->unpublished()->create(['title' => 'A draft']);

        $response = $this->get(route('rss'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->assertSeeInOrder(['Newer story', 'Older story'])
            ->assertSee('<link>'.route('posts.show', ['post' => $new, 'locale' => 'en']).'</link>', false)
            ->assertSee('<guid isPermaLink="true">'.route('posts.show', ['post' => $old, 'locale' => 'en']).'</guid>', false)
            ->assertSee('<language>en</language>', false)
            ->assertDontSee('A draft');

        // Nothing leads to the outlet the post came from.
        $response->assertDontSee($new->original_url, false);
    }

    public function test_the_feed_has_the_newest_thirty_posts(): void
    {
        Post::factory()->count(35)->for($this->category('news'))->create();

        $this->assertSame(30, substr_count($this->get(route('rss'))->getContent(), '<item>'));
    }

    public function test_a_section_has_a_feed_of_its_own(): void
    {
        Post::factory()->for($this->category('news'))->create(['title' => 'In the news']);
        Post::factory()->for($this->category('analysis'))->create(['title' => 'In the analysis']);

        $this->get(route('rss', ['category' => 'analysis']))
            ->assertOk()
            ->assertSee('In the analysis')
            ->assertDontSee('In the news')
            ->assertSee('<atom:link href="'.route('rss', ['locale' => 'en', 'category' => 'analysis']).'"', false);
    }

    public function test_the_feed_follows_the_language_in_the_address(): void
    {
        $post = Post::factory()->for($this->category('news'))->create(['title' => 'In English', 'language' => 'en']);
        $post->translations()->create(['locale' => 'ro', 'title' => 'În română']);

        $this->get(route('rss', ['locale' => 'ro']))
            ->assertSee('În română')
            ->assertSee('<language>ro</language>', false)
            ->assertSee(route('posts.show', ['post' => $post, 'locale' => 'ro']), false);
    }

    public function test_a_propaganda_post_carries_the_teams_note_and_not_its_excerpt(): void
    {
        $source = Source::factory()->create(['type' => SourceType::StateMedia, 'slug' => 'rodong-sinmun']);
        Post::factory()->for($this->category('propaganda'))->for($source)->create([
            'title' => 'The leader inspects a farm',
            'excerpt' => 'Glorious harvest under the great leader.',
            'editorial_note' => 'The article does not mention the shortages.',
        ]);

        $this->get(route('rss', ['category' => 'propaganda', 'source' => 'rodong-sinmun']))
            ->assertOk()
            ->assertSee('The leader inspects a farm')
            ->assertSee('The article does not mention the shortages.')
            ->assertDontSee('Glorious harvest');
    }

    public function test_unknown_sections_topics_and_outlets_are_not_found(): void
    {
        $this->get(route('rss', ['category' => 'does-not-exist']))->assertNotFound();
        $this->get(route('rss', ['topic' => 'does-not-exist']))->assertNotFound();
        // An outlet is a subsection of propaganda only.
        $this->get(route('rss', ['category' => 'news', 'source' => 'rodong-sinmun']))->assertNotFound();
    }

    public function test_pages_announce_the_feeds_to_readers_and_browsers(): void
    {
        $this->get(route('glossary'))
            ->assertSee('<link rel="alternate" type="application/rss+xml"', false)
            ->assertSee('href="'.route('rss', ['locale' => 'en']).'"', false);

        $this->get(route('home', ['category' => 'analysis']))
            ->assertSee('href="'.route('rss', ['locale' => 'en', 'category' => 'analysis']).'"', false);
    }
}
