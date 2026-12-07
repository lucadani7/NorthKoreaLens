<?php

namespace Tests\Feature;

use App\Console\Commands\CheckLinks;
use App\Links\LinkCollector;
use App\Models\Category;
use App\Models\LinkCheck;
use App\Models\Post;
use App\Models\Source;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckLinksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['links.delay_ms' => 0, 'links.alert_after' => 2, 'launch_alert.ntfy.topic' => 'test-topic']);
    }

    /** One post whose "original article" link is the given address: the simplest way to give the checker an address. */
    private function pointTo(string $url): Post
    {
        $this->seed(CategorySeeder::class);

        return Post::factory()->for(Category::where('slug', 'news')->firstOrFail())->create(['original_url' => $url]);
    }

    private function check(): void
    {
        $this->artisan('links:check', ['--only' => 'posts', '--posts' => 100])->assertSuccessful();
    }

    /** What the sites answer from now on. A new answer must not stand behind the old one, so the old ones are dropped. */
    private function answer(array $stubs): void
    {
        app()->forgetInstance(Factory::class);
        Http::clearResolvedInstances();
        Http::fake($stubs);
    }

    private function statusOf(string $url): string
    {
        return LinkCheck::where('url_hash', LinkCheck::hash($url))->firstOrFail()->status;
    }

    public function test_a_working_link_is_ok(): void
    {
        $this->pointTo('https://news.example/story');
        Http::fake(['news.example/*' => Http::response('', 200)]);

        $this->check();

        $this->assertSame('ok', $this->statusOf('https://news.example/story'));
    }

    public function test_a_removed_page_is_dead_and_a_site_that_refuses_robots_is_not(): void
    {
        $this->pointTo('https://news.example/gone');
        $this->pointTo('https://other.example/closed');
        Http::fake([
            'news.example/*' => Http::response('', 404),
            'other.example/*' => Http::response('', 403),
        ]);

        $this->check();

        $this->assertSame('dead', $this->statusOf('https://news.example/gone'));
        $this->assertSame('blocked', $this->statusOf('https://other.example/closed'));
    }

    public function test_a_site_that_does_not_like_head_is_asked_again_with_get(): void
    {
        $this->pointTo('https://picky.example/page');
        Http::fake(fn (Request $request) => $request->method() === 'HEAD' ? Http::response('', 405) : Http::response('', 200));

        $this->check();

        $this->assertSame('ok', $this->statusOf('https://picky.example/page'));
    }

    public function test_a_site_that_does_not_answer_is_unreachable(): void
    {
        $this->pointTo('https://down.example/page');
        Http::fake(['down.example/*' => fn () => throw new ConnectionException('Could not resolve host')]);

        $this->check();

        $this->assertSame('unreachable', $this->statusOf('https://down.example/page'));
    }

    public function test_a_server_error_is_unreachable(): void
    {
        $this->pointTo('https://down.example/page');
        Http::fake(['down.example/*' => Http::response('', 503)]);

        $this->check();

        $this->assertSame('unreachable', $this->statusOf('https://down.example/page'));
    }

    public function test_a_link_that_moved_for_good_is_reported_as_moved(): void
    {
        $this->pointTo('https://old.example/story');
        Http::fake([
            'old.example/*' => Http::response('', 301, ['Location' => 'https://new.example/story-2']),
            'new.example/*' => Http::response('', 200),
        ]);

        $this->check();

        $check = LinkCheck::where('url_hash', LinkCheck::hash('https://old.example/story'))->firstOrFail();
        $this->assertSame('moved', $check->status);
        $this->assertSame('https://new.example/story-2', $check->final_url);
    }

    public function test_http_to_https_and_www_are_not_a_move(): void
    {
        $this->pointTo('http://www.news.example/story/');
        Http::fake([
            'www.news.example/*' => Http::response('', 301, ['Location' => 'https://news.example/story']),
            'news.example/*' => Http::response('', 200),
        ]);

        $this->check();

        $this->assertSame('ok', $this->statusOf('http://www.news.example/story/'));
    }

    public function test_a_page_that_sends_everyone_to_the_home_page_is_dead(): void
    {
        $this->pointTo('https://news.example/2024/removed-article');
        Http::fake([
            'news.example/2024/*' => Http::response('', 302, ['Location' => '/']),
            'news.example' => Http::response('', 200),
            'news.example/' => Http::response('', 200),
        ]);

        $this->check();

        $this->assertSame('dead', $this->statusOf('https://news.example/2024/removed-article'));
    }

    public function test_a_removed_youtube_video_is_dead(): void
    {
        $this->pointTo('https://www.youtube.com/watch?v=abcdefghijk');
        Http::fake(['www.youtube.com/oembed*' => Http::response('', 404)]);

        $this->check();

        $this->assertSame('dead', $this->statusOf('https://www.youtube.com/watch?v=abcdefghijk'));
    }

    public function test_a_youtube_video_that_cannot_be_embedded_is_not_taken_for_dead(): void
    {
        $this->pointTo('https://www.youtube.com/watch?v=abcdefghijk');
        Http::fake(['www.youtube.com/oembed*' => Http::response('', 401)]);

        $this->check();

        $this->assertSame('blocked', $this->statusOf('https://www.youtube.com/watch?v=abcdefghijk'));
    }

    public function test_sites_under_kp_are_never_visited(): void
    {
        $this->pointTo('http://www.rodong.rep.kp/en/index.php');
        Http::fake();

        $this->check();

        Http::assertNothingSent();
        $this->assertSame(0, LinkCheck::count());
    }

    public function test_the_owner_is_told_once_and_only_after_the_link_failed_twice(): void
    {
        $this->pointTo('https://news.example/gone');
        Http::fake([
            'news.example/*' => Http::response('', 404),
            'ntfy.sh*' => Http::response('', 200),
        ]);

        $this->check();
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'ntfy.sh'));

        $this->check();
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'ntfy.sh') && str_contains((string) $request['message'], 'https://news.example/gone'));

        $this->check();
        $this->assertCount(1, Http::recorded(fn (Request $request) => str_contains($request->url(), 'ntfy.sh')));
        $this->assertSame(3, LinkCheck::firstOrFail()->failures);
    }

    public function test_a_link_that_works_again_starts_over(): void
    {
        $this->pointTo('https://news.example/flaky');
        $this->answer(['news.example/*' => Http::response('', 404), 'ntfy.sh*' => Http::response('', 200)]);

        $this->check();
        $this->check();
        $this->assertNotNull(LinkCheck::firstOrFail()->alerted_at);

        $this->answer(['news.example/*' => Http::response('', 200)]);
        $this->check();

        $check = LinkCheck::firstOrFail();
        $this->assertSame('ok', $check->status);
        $this->assertSame(0, $check->failures);
        $this->assertNull($check->failing_since);
        $this->assertNull($check->alerted_at);
    }

    public function test_a_blocked_check_does_not_clear_the_count(): void
    {
        $this->pointTo('https://news.example/page');
        $this->answer(['news.example/*' => Http::response('', 404)]);
        $this->check();

        $this->answer(['news.example/*' => Http::response('', 403)]);
        $this->check();

        $check = LinkCheck::firstOrFail();
        $this->assertSame('blocked', $check->status);
        $this->assertSame(1, $check->failures);
    }

    public function test_the_longest_unchecked_posts_come_first(): void
    {
        $this->pointTo('https://old.example/page');
        $this->pointTo('https://never.example/page');
        $this->pointTo('https://recent.example/page');

        LinkCheck::create(['url_hash' => LinkCheck::hash('https://old.example/page'), 'url' => 'https://old.example/page', 'status' => 'ok', 'checked_at' => now()->subDays(30)]);
        LinkCheck::create(['url_hash' => LinkCheck::hash('https://recent.example/page'), 'url' => 'https://recent.example/page', 'status' => 'ok', 'checked_at' => now()->subDay()]);

        $this->assertSame(
            ['https://never.example/page', 'https://old.example/page'],
            array_keys((new LinkCollector)->posts(2)),
        );
    }

    public function test_unfinished_and_draft_posts_are_not_checked(): void
    {
        $this->seed(CategorySeeder::class);
        Post::factory()->for(Category::where('slug', 'news')->firstOrFail())->unpublished()->create(['original_url' => 'https://draft.example/page']);

        $this->assertSame([], (new LinkCollector)->posts(10));
    }

    public function test_addresses_are_found_in_json_and_markdown(): void
    {
        $found = LinkCollector::inJson([
            'sources' => [['name' => 'Daily NK', 'url' => 'https://www.dailynk.com/a']],
            'body' => 'See [the report](https://example.org/report) and <https://example.net/x>. Not a link: example.com.',
            'count' => 3,
        ]);

        $this->assertEqualsCanonicalizing(['https://www.dailynk.com/a', 'https://example.org/report', 'https://example.net/x'], $found);
    }

    public function test_the_links_in_our_own_files_are_found_and_checkable(): void
    {
        $collector = new LinkCollector;
        $links = $collector->data() + $collector->pages();

        $this->assertGreaterThan(40, count($links));

        foreach (array_keys($links) as $url) {
            $this->assertTrue(LinkCollector::checkable($url), $url);
            $this->assertStringNotContainsString('#', $url);
        }
    }

    public function test_the_whole_run_over_our_own_files_works(): void
    {
        Http::fake(['*' => Http::response('', 200)]);

        $this->artisan('links:check', ['--only' => 'data'])
            ->expectsOutputToContain('addresses to visit.')
            ->assertSuccessful();

        $this->assertGreaterThan(20, LinkCheck::count());
        $this->assertSame(0, LinkCheck::where('status', '!=', 'ok')->count());
    }

    public function test_an_unknown_place_is_refused(): void
    {
        $this->artisan('links:check', ['--only' => 'nowhere'])->assertExitCode(CheckLinks::INVALID);
    }

    public function test_every_active_source_website_is_checked(): void
    {
        Source::factory()->create(['website_url' => 'https://outlet.example', 'is_active' => true]);
        Source::factory()->create(['website_url' => 'https://closed.example', 'is_active' => false]);
        Http::fake(['*' => Http::response('', 200)]);

        $this->artisan('links:check', ['--only' => 'sources'])->assertSuccessful();

        $this->assertNotNull(LinkCheck::where('url', 'https://outlet.example')->first());
        $this->assertNull(LinkCheck::where('url', 'https://closed.example')->first());
    }
}
