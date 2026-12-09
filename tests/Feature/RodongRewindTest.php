<?php

namespace Tests\Feature;

use App\Filament\Resources\Posts\Pages\EditPost;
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

        $this->get($show, ['CF-IPCountry' => 'KR'])
            ->assertInertia(fn (Assert $page) => $page
                ->where('post.originalUrl', null)
                ->has('revisionHistory', 1)
                ->where('revisionHistory.0.before', ['Original passage.'])
                ->where('revisionHistory.0.after', ['Approved passage.'])
                ->where('revisionHistory.0.explanation', 'Editor confirmed the wording.')
                ->missing('revisionHistory.0.source_url'));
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
