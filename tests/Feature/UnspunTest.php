<?php

namespace Tests\Feature;

use App\Data\PostData;
use App\Feeds\FeedImporter;
use App\Feeds\FeedItem;
use App\Jobs\AnalyzeStateMediaPost;
use App\Models\Category;
use App\Models\Post;
use App\Models\Source;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class UnspunTest extends TestCase
{
    use RefreshDatabase;

    private const ARTICLE = 'http://www.rodong.rep.kp/en/index.php?MTJAMjAyNi0xMS0yMi0wMDRAMkAxQEAwQDRA==';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
        config(['services.unspun.url' => 'http://unspun:8080', 'services.unspun.token' => 'secret']);
    }

    private function rodong(): Source
    {
        return Source::factory()->stateMedia()->create([
            'name' => 'Rodong Sinmun',
            'slug' => 'rodong-sinmun',
            'feed_url' => 'http://www.rodong.rep.kp/en/',
            'feed_format' => 'rodong',
            'needs_review' => true,
        ]);
    }

    private function item(): FeedItem
    {
        return new FeedItem(
            guid: 'rodong:2026-11-22-004',
            title: 'New Houses Built at Taedonggang Combined Fruit Farm',
            link: self::ARTICLE,
            excerpt: null,
            imageUrl: null,
            publishedAt: null,
        );
    }

    private function rodongPost(array $attributes = []): Post
    {
        return Post::factory()->unpublished()->create([
            'source_id' => $this->rodong()->id,
            'category_id' => Category::where('slug', 'propaganda')->value('id') ?? Category::factory(),
            'original_url' => self::ARTICLE,
            'excerpt' => null,
            'editorial_note' => null,
            ...$attributes,
        ]);
    }

    private function fakeService(): void
    {
        Http::fake([
            'unspun:8080/*' => Http::response([
                'headline' => 'New Houses Built at Taedonggang Combined Fruit Farm',
                'excerpt' => 'New houses were built at the Taedonggang Combined Fruit Farm.',
                'suggestedEditorialNote' => 'This report comes exclusively from North Korean state media.',
                'detectedTechniques' => ['Personality cult & infallible leadership framing'],
            ]),
        ]);
    }

    public function test_a_new_rodong_post_is_sent_to_the_service(): void
    {
        Queue::fake();

        $this->assertTrue((new FeedImporter)->import($this->rodong(), $this->item()));

        Queue::assertPushed(AnalyzeStateMediaPost::class, 1);
        // On its own queue, so audio and feed jobs never wait behind a slow Rodong Sinmun page.
        Queue::assertPushedOn('unspun', AnalyzeStateMediaPost::class);
    }

    public function test_nothing_is_sent_without_a_service_url(): void
    {
        Queue::fake();
        config(['services.unspun.url' => null]);

        (new FeedImporter)->import($this->rodong(), $this->item());

        Queue::assertNotPushed(AnalyzeStateMediaPost::class);
    }

    public function test_posts_from_other_sources_are_not_sent(): void
    {
        Queue::fake();

        (new FeedImporter)->import(Source::factory()->create(), $this->item());

        Queue::assertNotPushed(AnalyzeStateMediaPost::class);
    }

    public function test_the_answer_is_stored_as_a_proposal_and_not_shown(): void
    {
        $this->fakeService();
        $post = $this->rodongPost();

        (new AnalyzeStateMediaPost($post))->handle();

        $post->refresh();
        $this->assertSame('pending', $post->proposal_status);
        $this->assertSame('New houses were built at the Taedonggang Combined Fruit Farm.', $post->proposed_excerpt);
        $this->assertSame('This report comes exclusively from North Korean state media.', $post->proposed_editorial_note);
        $this->assertSame(['Personality cult & infallible leadership framing'], $post->proposal_techniques);
        $this->assertNotNull($post->proposal_analyzed_at);

        // Nothing reaches the site before an editor applies it.
        $this->assertNull($post->excerpt);
        $this->assertNull($post->editorial_note);

        Http::assertSent(fn (Request $request) => $request->url() === 'http://unspun:8080/api/unspin'
            && $request['url'] === self::ARTICLE
            && $request->hasHeader('X-Unspun-Token', 'secret'));
    }

    public function test_an_editors_decision_is_kept_unless_forced(): void
    {
        $this->fakeService();
        $post = $this->rodongPost(['proposal_status' => 'rejected']);

        (new AnalyzeStateMediaPost($post))->handle();
        $this->assertSame('rejected', $post->refresh()->proposal_status);
        Http::assertNothingSent();

        (new AnalyzeStateMediaPost($post, force: true))->handle();
        $this->assertSame('pending', $post->refresh()->proposal_status);
    }

    public function test_applying_copies_the_proposal_and_keeps_empty_fields(): void
    {
        $post = $this->rodongPost([
            'excerpt' => 'Old excerpt',
            'editorial_note' => 'Old note',
        ]);
        $post->forceFill([
            'proposed_excerpt' => 'New excerpt',
            'proposed_editorial_note' => null,
            'proposal_status' => 'pending',
        ])->save();

        $post->applyProposal();

        $post->refresh();
        $this->assertSame('New excerpt', $post->excerpt);
        $this->assertSame('Old note', $post->editorial_note);
        $this->assertSame('applied', $post->proposal_status);
    }

    public function test_the_command_queues_posts_without_a_proposal(): void
    {
        Queue::fake();
        $waiting = $this->rodongPost();
        Post::factory()->create(['source_id' => $waiting->source_id, 'proposal_status' => 'applied']);

        $this->artisan('posts:unspin')->assertSuccessful();

        Queue::assertPushed(AnalyzeStateMediaPost::class, 1);
        Queue::assertPushed(AnalyzeStateMediaPost::class, fn ($job) => $job->post->is($waiting));
    }

    public function test_the_command_can_redo_the_pending_proposals_only(): void
    {
        Queue::fake();
        $pending = $this->rodongPost(['proposal_status' => 'pending']);
        Post::factory()->create(['source_id' => $pending->source_id, 'proposal_status' => 'rejected']);
        Post::factory()->create(['source_id' => $pending->source_id, 'proposal_status' => null]);

        $this->artisan('posts:unspin', ['--pending' => true])->assertSuccessful();

        Queue::assertPushed(AnalyzeStateMediaPost::class, 1);
        Queue::assertPushed(AnalyzeStateMediaPost::class, fn ($job) => $job->post->is($pending));
    }

    public function test_a_proposal_that_changes_nothing_needs_no_review(): void
    {
        $this->fakeService();
        $post = $this->rodongPost([
            'excerpt' => 'New houses were built at the Taedonggang Combined Fruit Farm.',
            'editorial_note' => 'This report comes exclusively from North Korean state media.',
        ]);

        (new AnalyzeStateMediaPost($post))->handle();

        $this->assertSame('unchanged', $post->refresh()->proposal_status);
    }

    public function test_an_article_with_only_propaganda_keeps_its_excerpt_and_says_why(): void
    {
        Http::fake([
            'unspun:8080/*' => Http::response([
                'excerpt' => '',
                'suggestedEditorialNote' => 'This report comes exclusively from Rodong Sinmun.',
                'detectedTechniques' => [],
                'noExcerptReason' => 'propaganda_only',
            ]),
        ]);
        $post = $this->rodongPost(['excerpt' => 'Old excerpt']);

        (new AnalyzeStateMediaPost($post))->handle();

        $post->refresh();
        $this->assertNull($post->proposed_excerpt);
        $this->assertSame('propaganda_only', $post->proposal_reason);
        $this->assertSame('pending', $post->proposal_status);

        $post->applyProposal();
        $this->assertSame('Old excerpt', $post->refresh()->excerpt);
    }

    public function test_readers_are_told_why_a_post_has_no_excerpt(): void
    {
        $post = $this->rodongPost();
        $post->forceFill([
            'proposed_excerpt' => null,
            'proposal_reason' => 'propaganda_only',
            'proposal_status' => 'pending',
        ])->save();

        $post->applyProposal();

        $post->refresh()->load(['source', 'category', 'topics', 'translations']);
        $this->assertSame('propaganda_only', $post->no_excerpt_reason);
        $this->assertSame('propaganda_only', PostData::fromModel($post)->noExcerptReason);

        // Once the post has an excerpt, in the reader's language or the original, the reason is not shown.
        $post->translations()->create(['locale' => 'ro', 'title' => 'Case noi', 'excerpt' => 'Au fost construite case noi.']);
        $this->assertNull($post->refresh()->noExcerptReasonFor('ro'));
        $this->assertSame('propaganda_only', $post->noExcerptReasonFor('de'));

        $post->update(['excerpt' => 'New houses were built.']);
        $this->assertNull($post->refresh()->noExcerptReasonFor('de'));
    }

    public function test_a_proposal_with_an_excerpt_clears_the_reason(): void
    {
        $post = $this->rodongPost(['no_excerpt_reason' => 'text_not_found']);
        $post->forceFill(['proposed_excerpt' => 'New excerpt', 'proposal_status' => 'pending'])->save();

        $post->applyProposal();

        $this->assertNull($post->refresh()->no_excerpt_reason);
    }

    public function test_posts_published_without_their_text_are_tried_again(): void
    {
        Queue::fake();
        $waiting = $this->rodongPost(['proposal_status' => 'applied', 'no_excerpt_reason' => 'text_not_found']);
        Post::factory()->create(['source_id' => $waiting->source_id, 'proposal_status' => 'applied', 'no_excerpt_reason' => 'propaganda_only']);

        $this->artisan('posts:unspin')->assertSuccessful();

        Queue::assertPushed(AnalyzeStateMediaPost::class, 1);
        Queue::assertPushed(AnalyzeStateMediaPost::class, fn ($job) => $job->post->is($waiting));

        $this->fakeService();
        (new AnalyzeStateMediaPost($waiting))->handle();
        $this->assertSame('pending', $waiting->refresh()->proposal_status);
    }

    public function test_applying_shows_the_detected_techniques_to_readers(): void
    {
        $post = $this->rodongPost();
        $post->forceFill([
            'proposed_excerpt' => 'New houses were built.',
            'proposal_techniques' => [
                'Ideological triumphalism & claimed invincibility',
                'Personality cult & infallible leadership framing',
                'Something the site does not know',
            ],
            'proposal_status' => 'pending',
        ])->save();

        $this->assertSame([], $post->shownPropagandaTechniques());

        $post->applyProposal();

        $post->refresh()->load(['source', 'category', 'topics', 'translations']);
        $this->assertSame(['triumphalism', 'personality_cult'], $post->propaganda_techniques);
        // Always in the same order on the site, whatever order the service sent them in.
        $this->assertSame(['personality_cult', 'triumphalism'], PostData::fromModel($post)->propagandaTechniques);
    }

    public function test_leftovers_from_an_older_service_never_reach_the_proposal(): void
    {
        Http::fake([
            'unspun:8080/*' => Http::response([
                'excerpt' => 'Rodong Sinmun Dispatch (Source: DPRK state media / KCNA — no independent factual details extracted).',
                'suggestedEditorialNote' => "What the article doesn't say: This report comes exclusively from North Korean state media (Rodong Sinmun / KCNA) and cannot be independently verified. Propaganda techniques flagged for AI & editorial review: Personality cult & infallible leadership framing.",
                'detectedTechniques' => ['Personality cult & infallible leadership framing'],
            ]),
        ]);
        $post = $this->rodongPost();

        (new AnalyzeStateMediaPost($post))->handle();

        $post->refresh();
        $this->assertNull($post->proposed_excerpt);
        $this->assertSame('propaganda_only', $post->proposal_reason);
        $this->assertSame('This report comes exclusively from North Korean state media (Rodong Sinmun) and cannot be independently verified.', $post->proposed_editorial_note);
    }
}
