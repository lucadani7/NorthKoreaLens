<?php

namespace Tests\Feature;

use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Posts\RelationManagers\RodongRevisionsRelationManager;
use App\Models\Category;
use App\Models\Post;
use App\Models\RodongRevision;
use App\Models\Source;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Tests\TestCase;

class RodongRewindTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'http://www.rodong.rep.kp/en/index.php?example';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
        config(['inertia.ssr.enabled' => false]);
    }

    public function test_it_records_the_baseline_ignores_formatting_and_compares_against_the_last_success(): void
    {
        $post = $this->rodongPost();
        $this->travelTo(now()->startOfHour());
        $firstCheckedAt = now();
        Http::preventStrayRequests();
        Http::fake([
            self::URL => Http::sequence()
                ->push($this->article('The headline', 'First sentence.', 'Second paragraph.'))
                ->push($this->article('  The&nbsp;<em>headline</em> ', 'First <strong>sentence.</strong>', 'Second<br>paragraph.'))
                ->push('<div id="articleContent"><p class="TitleP">Missing paragraphs</p></div>')
                ->pushStatus(503)
                ->push($this->article('Updated headline', 'Revised sentence.', 'Second paragraph.')),
        ]);

        $this->artisan('rodong-rewind:check')->assertSuccessful();
        $baseline = $post->rodongRevisions()->sole();
        $this->assertSame(RodongRevision::BASELINE, $baseline->status);
        $this->assertSame('The headline', $baseline->title);
        $this->assertSame(['First sentence.', 'Second paragraph.'], $baseline->paragraphs);
        $this->assertEquals($firstCheckedAt, $baseline->checked_at);

        $this->travel(1)->hours();
        $this->artisan('rodong-rewind:check')->assertSuccessful();
        $lastSuccessfulCheck = now();
        $this->assertSame(1, $post->rodongRevisions()->count());
        $this->assertEquals($lastSuccessfulCheck, $baseline->refresh()->last_confirmed_at);

        $this->travel(1)->hours();
        $this->artisan('rodong-rewind:check')->assertFailed();
        $this->artisan('rodong-rewind:check')->assertFailed();
        $this->assertSame(2, $post->rodongRevisions()->where('status', RodongRevision::FAILED)->count());
        $this->assertEquals($lastSuccessfulCheck, $baseline->refresh()->last_confirmed_at);

        $this->travel(1)->hours();
        $this->artisan('rodong-rewind:check')->assertSuccessful();
        $change = $post->rodongRevisions()->where('status', RodongRevision::PENDING)->sole();
        $this->assertTrue($change->previous->is($baseline));
        $this->assertEquals($lastSuccessfulCheck, $change->previous_checked_at);
        $this->assertEquals(now(), $change->checked_at);
        $this->assertSame([
            'before' => ['The headline', 'First sentence.'],
            'after' => ['Updated headline', 'Revised sentence.'],
        ], $change->differences);
        Http::assertSentCount(5);
    }

    public function test_only_approved_passages_are_public_and_the_original_link_is_hidden_in_south_korea(): void
    {
        $post = $this->rodongPost();
        Post::factory()->for(Source::factory()->stateMedia())->create(['original_url' => 'https://example.com']);
        Http::preventStrayRequests();
        Http::fake([
            self::URL => Http::sequence()
                ->push($this->article('Headline', 'Original passage.'))
                ->push($this->article('Headline', 'Approved passage.'))
                ->push($this->article('Headline', 'Rejected passage.')),
        ]);
        $this->artisan('rodong-rewind:check')->assertSuccessful();
        $this->artisan('rodong-rewind:check')->assertSuccessful();
        $this->artisan('rodong-rewind:check')->assertSuccessful();

        $listing = route('propaganda.rodong-rewind', ['locale' => 'ro']);
        $this->get($listing)->assertInertia(fn (Assert $page) => $page
            ->component('rodong-rewind')
            ->where('activeCategory', 'rodong-rewind')
            ->has('revisions', 0));

        $show = route('posts.show', $post);
        $this->get($show)->assertOk()->assertInertia(fn (Assert $page) => $page->has('revisionHistory', 0));

        $changes = $post->rodongRevisions()->where('status', RodongRevision::PENDING)->orderBy('id')->get();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);
        Livewire::test(RodongRevisionsRelationManager::class, [
            'ownerRecord' => $post,
            'pageClass' => EditPost::class,
        ])
            ->callTableAction('approve', $changes[0], ['explanation' => 'Editor confirmed the wording.'])
            ->assertHasNoTableActionErrors()
            ->callTableAction('reject', $changes[1], ['explanation' => 'Internal note.'])
            ->assertHasNoTableActionErrors();
        $this->assertSame(RodongRevision::REJECTED, $changes[1]->refresh()->status);
        $this->assertSame('Internal note.', $changes[1]->explanation);
        $this->actingAsGuest();

        $this->get($listing, ['CF-IPCountry' => 'KR'])->assertInertia(fn (Assert $page) => $page
            ->has('revisions', 1)
            ->where('revisions.0.id', $changes[0]->id)
            ->where('revisions.0.explanation', 'Editor confirmed the wording.')
            ->missing('revisions.0.source_url'));
        $this->assertNotNull($changes[0]->refresh()->approved_at);
        $this->assertNull($changes[1]->approved_at);

        $this->get($show, ['CF-IPCountry' => 'KR'])
            ->assertInertia(fn (Assert $page) => $page
                ->where('post.originalUrl', null)
                ->has('revisionHistory', 1)
                ->where('revisionHistory.0.before', ['Original passage.'])
                ->where('revisionHistory.0.after', ['Approved passage.'])
                ->where('revisionHistory.0.explanation', 'Editor confirmed the wording.')
                ->missing('revisionHistory.0.source_url'));
    }

    public function test_the_public_page_is_available_to_everyone_and_the_admin_urls_are_protected(): void
    {
        $post = $this->rodongPost();
        $this->pendingChange($post, 'Private change');
        $edit = PostResource::getUrl('edit', ['record' => $post]);
        $public = route('propaganda.rodong-rewind');

        $assertPublicPage = fn () => $this->get($public)->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('rodong-rewind')->has('revisions', 0));

        $assertPublicPage();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get($edit)->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->create());
        $assertPublicPage();
        $this->get('/admin')->assertForbidden();
        $this->get($edit)->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        $assertPublicPage();
        $this->get('/admin')->assertOk();
        $this->get($edit)->assertOk();
    }

    public function test_moderation_rechecks_admin_access_on_every_action_request(): void
    {
        $post = $this->rodongPost();
        $admin = User::factory()->admin()->create();
        $reader = User::factory()->create();

        foreach (['approve' => RodongRevision::APPROVED, 'reject' => RodongRevision::REJECTED] as $action => $status) {
            $revision = $this->pendingChange($post, 'Private change');
            foreach ([null, $reader, $admin] as $actor) {
                // Start with a valid admin snapshot and an open action, then change roles.
                $this->actingAs($admin);
                $component = Livewire::test(RodongRevisionsRelationManager::class, [
                    'ownerRecord' => $post,
                    'pageClass' => EditPost::class,
                ])->mountTableAction($action, $revision);

                if ($actor === null) {
                    $this->actingAsGuest();
                } else {
                    $this->actingAs($actor);
                }

                $component->call('callMountedAction')->assertStatus($actor === $admin ? 200 : 403);
                $this->assertSame($actor === $admin ? $status : RodongRevision::PENDING, $revision->refresh()->status);
            }
        }
    }

    public function test_the_public_list_orders_approvals_and_links_to_distinct_comparisons(): void
    {
        $post = $this->rodongPost();
        $first = $this->pendingChange($post, 'First edit');
        $this->travel(20)->minutes();
        $second = $this->pendingChange($post, 'Second edit');
        $second->update(['previous_checked_at' => null]);
        $this->pendingChange($post, 'Pending edit');

        // Approve in reverse check order so the listing has to use the decision time.
        $second->review(true, null);
        $this->travel(1)->hours();
        $first->review(true, 'Reviewed later.');
        $this->pendingChange($post, 'Rejected edit')->review(false, null);

        $retracted = $post->replicate();
        $retracted->guid = null;
        $retracted->save();
        $this->pendingChange($retracted, 'Retracted edit')->review(true, null);
        $retracted->delete();

        $unpublished = $post->replicate();
        $unpublished->guid = null;
        $unpublished->published_at = null;
        $unpublished->save();
        $this->pendingChange($unpublished, 'Unpublished edit')->review(true, null);

        $postPath = route('posts.show', ['locale' => 'ro', 'post' => $post], absolute: false);
        $listing = route('propaganda.rodong-rewind', ['locale' => 'ro']);
        $this->withCookie(config('locales.cookie'), 'ro')->get('/propaganda/rodong-rewind')->assertRedirect($listing);
        $this->get($listing)->assertInertia(fn (Assert $page) => $page
            ->has('revisions', 2)
            ->where('revisions.0.title', $post->title)
            ->where('revisions.0.from', $first->previous_checked_at->toIso8601String())
            ->where('revisions.0.to', $first->checked_at->toIso8601String())
            ->where('revisions.0.comparisonUrl', $postPath.'#rodong-revision-'.$first->id)
            ->where('revisions.1.comparisonUrl', $postPath.'#rodong-revision-'.$second->id)
            ->where('revisions.1.from', null)
            ->where('revisions.1.explanation', null));

        $this->get($postPath, ['CF-IPCountry' => 'KR'])->assertInertia(fn (Assert $page) => $page
            ->where('post.originalUrl', null)
            ->has('revisionHistory', 2)
            ->where('revisionHistory.0.anchor', 'rodong-revision-'.$second->id)
            ->where('revisionHistory.0.after', ['Second edit'])
            ->where('revisionHistory.0.from', null)
            ->where('revisionHistory.0.to', $second->checked_at->toIso8601String())
            ->where('revisionHistory.1.anchor', 'rodong-revision-'.$first->id)
            ->where('revisionHistory.1.after', ['First edit'])
            ->where('revisionHistory.1.from', $first->previous_checked_at->toIso8601String())
            ->where('revisionHistory.1.to', $first->checked_at->toIso8601String()));
    }

    public function test_the_public_list_paginates_with_localized_links(): void
    {
        $post = $this->rodongPost();
        for ($index = 1; $index <= 21; $index++) {
            $this->pendingChange($post, "Edit {$index}")->review(true, null);
        }

        $listing = route('propaganda.rodong-rewind', ['locale' => 'ro']);
        $this->get($listing)->assertInertia(fn (Assert $page) => $page
            ->has('revisions', 20)
            ->where('pagination.nextPageUrl', $listing.'?page=2'));
        $this->get($listing.'?page=2')->assertInertia(fn (Assert $page) => $page
            ->has('revisions', 1)
            ->where('pagination.currentPage', 2)
            ->where('pagination.previousPageUrl', $listing.'?page=1'));
    }

    private function pendingChange(Post $post, string $text): RodongRevision
    {
        return $post->rodongRevisions()->create([
            'source_url' => $post->original_url,
            'status' => RodongRevision::PENDING,
            'checked_at' => now(),
            'previous_checked_at' => now()->subHour(),
            'title' => 'Headline',
            'paragraphs' => [$text],
            'differences' => ['before' => ['Original text'], 'after' => [$text]],
        ]);
    }

    private function rodongPost(): Post
    {
        $source = Source::factory()->stateMedia()->create(['slug' => Source::RODONG_SINMUN, 'feed_format' => 'rodong']);

        return Post::factory()->for($source)->for(Category::where('slug', Category::PROPAGANDA)->firstOrFail())
            ->create(['original_url' => self::URL]);
    }

    private function article(string $title, string ...$paragraphs): string
    {
        $content = implode('', array_map(fn (string $text) => '<p class="TextP">'.$text.'</p>', $paragraphs));

        return '<div id="articleContent"><p class="TitleP">'.$title.'</p>'.$content.'</div>';
    }
}
