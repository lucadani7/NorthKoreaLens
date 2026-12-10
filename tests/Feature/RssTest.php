<?php

namespace Tests\Feature;

use App\Enums\RodongChangeType;
use App\Enums\SourceType;
use App\Models\Category;
use App\Models\Post;
use App\Models\RodongRevision;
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

    public function test_rodong_rewind_feed_publishes_only_public_approvals_in_approval_order(): void
    {
        $source = Source::factory()->stateMedia()->create(['slug' => Source::RODONG_SINMUN]);
        $post = Post::factory()->for($this->category('propaganda'))->for($source)->create([
            'title' => 'Original title',
            'language' => 'en',
            'original_url' => 'https://www.rodong.rep.kp/en/index.php?example',
        ]);
        $post->translations()->create(['locale' => 'ro', 'title' => 'Titlu & comparație']);
        $pending = fn (Post $owner) => $owner->rodongRevisions()->create([
            'source_url' => $owner->original_url,
            'status' => RodongRevision::PENDING,
            'checked_at' => now(),
        ]);

        $newestApproval = $pending($post);
        $oldestApproval = $pending($post);
        $oldestApproval->review(true, null);
        $this->travel(1)->hours();
        $newestApproval->review(true, 'O corectură & o explicație.', RodongChangeType::Correction);
        $unapproved = $pending($post);
        $rejected = $pending($post);
        $rejected->review(false, 'Private rejection note');
        $legacy = $pending($post);
        RodongRevision::whereKey($legacy->id)->update(['status' => RodongRevision::APPROVED]);

        $withdrawn = Post::factory()->for($post->category)->for($source)->create();
        $withdrawnRevision = $pending($withdrawn);
        $withdrawnRevision->review(true, 'Withdrawn note');
        $withdrawn->delete();
        $draft = Post::factory()->for($post->category)->for($source)->unpublished()->create();
        $draftRevision = $pending($draft);
        $draftRevision->review(true, 'Draft note');

        $url = route('propaganda.rodong-rewind-rss', ['locale' => 'ro']);
        $response = $this->get($url, ['CF-IPCountry' => 'KR'])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->assertDontSee('rodong.rep.kp', false);
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $this->assertSame('ro', (string) $xml->channel->language);
        $this->assertSame(3, count($xml->channel->item));
        $items = $xml->channel->item;
        $postUrl = route('posts.show', ['post' => $post, 'locale' => 'ro']);

        $this->assertSame('Titlu & comparație', (string) $items[0]->title);
        $this->assertSame($postUrl.'#'.$newestApproval->comparisonAnchor(), (string) $items[0]->link);
        $this->assertSame($postUrl.'#'.$oldestApproval->comparisonAnchor(), (string) $items[1]->link);
        $this->assertSame($postUrl.'#'.$legacy->comparisonAnchor(), (string) $items[2]->link);
        $this->assertSame($newestApproval->refresh()->approved_at->toRfc2822String(), (string) $items[0]->pubDate);
        $this->assertFalse(isset($items[2]->pubDate));
        $this->assertSame('Corectură', (string) $items[0]->category);
        $this->assertSame('O corectură & o explicație.', (string) $items[0]->description);
        $this->assertFalse(isset($items[1]->category, $items[1]->description));
        $this->assertNotSame((string) $items[0]->guid, (string) $items[1]->guid);
        $response->assertDontSee($unapproved->comparisonAnchor(), false)
            ->assertDontSee($rejected->comparisonAnchor(), false)
            ->assertDontSee($withdrawnRevision->comparisonAnchor(), false)
            ->assertDontSee($draftRevision->comparisonAnchor(), false);
        $this->get($url, ['CF-IPCountry' => 'US'])->assertContent($response->getContent());

        $newestApproval->forceFill(['explanation' => 'Explicație actualizată.'])->save();
        $updated = simplexml_load_string($this->get($url)->getContent());
        $this->assertNotFalse($updated);
        $this->assertSame((string) $items[0]->guid, (string) $updated->channel->item[0]->guid);
        $this->assertSame('Explicație actualizată.', (string) $updated->channel->item[0]->description);
    }

    public function test_rodong_rewind_announces_its_feed_and_empty_rss_is_valid(): void
    {
        $url = route('propaganda.rodong-rewind-rss', ['locale' => 'ro']);
        $this->get(route('propaganda.rodong-rewind', ['locale' => 'ro']))
            ->assertOk()
            ->assertSee('type="application/rss+xml" title="'.config('app.name').' — RodongRewind" href="'.$url.'"', false);

        $response = $this->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $this->assertSame('rss', $xml->getName());
        $this->assertSame(0, count($xml->channel->item));
        $this->assertFalse(isset($xml->channel->lastBuildDate));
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
