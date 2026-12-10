<?php

namespace Tests\Feature;

use App\Filament\Pages\MapPlacesPage;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Posts\RelationManagers\MapPlacesRelationManager;
use App\Models\Category;
use App\Models\Post;
use App\Models\PostPlace;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Tests\TestCase;

class NewsMapPlacesTest extends TestCase
{
    use RefreshDatabase;

    private Category $news;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
        $this->news = Category::where('slug', Category::DEFAULT)->firstOrFail();
    }

    public function test_aliases_are_deduplicated_and_updates_preserve_editorial_decisions(): void
    {
        $post = Post::factory()->for($this->news)->create([
            'title' => 'Phenian · Pyongyang · 평양',
            'body' => 'A second meeting took place in Wonsan.',
        ]);
        foreach (['Phenian', 'Pyongyang', '평양에서'] as $alias) {
            $single = Post::factory()->for($this->news)->create(['title' => $alias, 'excerpt' => null]);
            $this->assertSame('pyongyang', $single->mapPlaces()->sole()->place);
        }

        $places = $post->mapPlaces()->orderBy('place')->get();
        $this->assertSame(['pyongyang', 'wonsan'], $places->pluck('place')->all());
        $this->assertStringContainsString('Phenian', $places[0]->snippet);
        $this->assertStringContainsString('Wonsan', $places[1]->snippet);

        $this->get(route('posts.show', ['post' => $post, 'locale' => 'ro']))
            ->assertInertia(fn (Assert $page) => $page->has('mapPlaces', 0));

        $this->actingAs(User::factory()->admin()->create(['locale' => 'ro']));
        $edit = PostResource::getUrl('edit', ['record' => $post, 'relation' => 'map-places']);
        $this->get($edit)->assertOk()
            ->assertSeeText('Confirmă')
            ->assertSeeText('Respinge')
            ->assertSeeText('Wonsan')
            ->assertSee('confirmPlace', false)
            ->assertSee('rejectPlace', false);

        Livewire::test(MapPlacesRelationManager::class, ['ownerRecord' => $post, 'pageClass' => EditPost::class])
            ->callTableAction('confirmPlace', $places[0])
            ->callTableAction('rejectPlace', $places[1]);

        $post->update(['title' => 'Pyongyang and Wonsan', 'body' => 'Later reports came from Kaesong.']);
        $post->update(['body' => 'The new account refers to Rason.']);
        $this->assertSame([
            'pyongyang' => PostPlace::CONFIRMED,
            'rason' => PostPlace::PENDING,
            'wonsan' => PostPlace::REJECTED,
        ], $post->mapPlaces()->orderBy('place')->pluck('status', 'place')->all());
        $this->assertStringContainsString('Pyongyang', $places[0]->refresh()->snippet);

        $this->actingAsGuest()->get(route('posts.show', ['post' => $post, 'locale' => 'ro']))
            ->assertInertia(fn (Assert $page) => $page->has('mapPlaces', 1)
                ->where('mapPlaces.0.id', 'pyongyang')
                ->where('mapPlaces.0.name', 'Phenian')
                ->missing('mapPlaces.0.snippet'));
        foreach (['wonsan', 'rason'] as $place) {
            $this->get(route('geography', ['locale' => 'ro', 'place' => $place]))
                ->assertInertia(fn (Assert $page) => $page->has('placeNews', 0));
        }
    }

    public function test_filament_renders_both_moderation_buttons_for_every_mapped_place(): void
    {
        $places = ['Pyongyang', 'Sinuiju', 'Hyesan', 'Chongjin', 'Rason', 'Wonsan', 'Kaesong'];
        $post = Post::factory()->for($this->news)->create(['title' => implode(', ', $places)]);
        $this->assertSame(count($places), $post->mapPlaces()->where('status', PostPlace::PENDING)->count());

        $this->actingAs(User::factory()->admin()->create(['locale' => 'ro']));
        $edit = PostResource::getUrl('edit', ['record' => $post, 'relation' => 'map-places']);
        $html = $this->get($edit)->assertOk()->getContent();

        $this->assertGreaterThanOrEqual(count($places), substr_count($html, 'confirmPlace'));
        $this->assertGreaterThanOrEqual(count($places), substr_count($html, 'rejectPlace'));

        $moderation = Livewire::test(MapPlacesRelationManager::class, [
            'ownerRecord' => $post, 'pageClass' => EditPost::class,
        ]);
        foreach ($post->mapPlaces()->get() as $suggestion) {
            $moderation->assertTableActionVisible('confirmPlace', $suggestion)
                ->assertTableActionVisible('rejectPlace', $suggestion);
        }
    }

    public function test_admins_can_add_multiple_places_and_reader_requests_are_forbidden(): void
    {
        $post = Post::factory()->for($this->news)->create(['title' => 'News without a location']);
        $edit = PostResource::getUrl('edit', ['record' => $post]);
        $admin = User::factory()->admin()->create();
        $reader = User::factory()->create();
        $component = fn () => Livewire::test(MapPlacesRelationManager::class, [
            'ownerRecord' => $post, 'pageClass' => EditPost::class,
        ]);

        $this->actingAs($admin);
        $this->get($edit)->assertOk()->assertSee('Places on the map');
        $this->get($edit.'?relation=map-places')->assertOk()->assertSeeLivewire(MapPlacesRelationManager::class);

        $component()->callTableAction('addPlaces', data: ['places' => ['unknown']])
            ->assertHasTableActionErrors();
        $this->assertSame(0, $post->mapPlaces()->count());
        $component()->callTableAction('addPlaces', data: ['places' => ['sinuiju', 'hyesan']])
            ->assertHasNoTableActionErrors();
        $this->assertSame(['hyesan', 'sinuiju'], $post->mapPlaces()->orderBy('place')->pluck('place')->all());

        $place = $post->mapPlaces()->where('place', 'hyesan')->firstOrFail();
        $rejectAction = $component();
        $this->actingAs($reader)->get($edit)->assertForbidden();
        $rejectAction->mountTableAction('rejectPlace', $place)->assertStatus(403);
        $this->assertSame(PostPlace::CONFIRMED, $place->refresh()->status);
    }

    public function test_the_admin_menu_opens_a_shared_moderation_queue(): void
    {
        $first = Post::factory()->for($this->news)->create(['title' => 'Phenian meeting']);
        $second = Post::factory()->for($this->news)->create(['title' => 'Wonsan report']);
        $confirm = $first->mapPlaces()->sole();
        $reject = $second->mapPlaces()->sole();
        $url = MapPlacesPage::getUrl();

        $this->get($url)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create(['locale' => 'ro']));
        $this->get('/admin')->assertOk()->assertSee($url)->assertSee(__('Places on the map'));
        $this->get($url)->assertOk()->assertSee('Phenian meeting')->assertSee('Wonsan report');

        Livewire::test(MapPlacesPage::class)
            ->assertCanSeeTableRecords([$confirm, $reject])
            ->filterTable('place', 'pyongyang')
            ->assertCanSeeTableRecords([$confirm])
            ->assertCanNotSeeTableRecords([$reject])
            ->callTableAction('confirmPlace', $confirm)
            ->filterTable('place', null)
            ->callTableAction('rejectPlace', $reject)
            ->assertCanNotSeeTableRecords([$confirm, $reject]);

        $this->assertSame(PostPlace::CONFIRMED, $confirm->refresh()->status);
        $this->assertSame(PostPlace::REJECTED, $reject->refresh()->status);
    }

    public function test_bulk_moderation_only_changes_selected_pending_suggestions(): void
    {
        $post = Post::factory()->for($this->news)->create(['title' => 'Phenian, Wonsan, Kaesong, Chongjin']);
        $places = $post->mapPlaces()->get()->keyBy('place');

        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(MapPlacesPage::class)
            ->callTableBulkAction('confirmSelectedPlaces', [$places['pyongyang'], $places['wonsan']])
            ->callTableBulkAction('rejectSelectedPlaces', [$places['kaesong']]);

        $this->assertSame([
            'chongjin' => PostPlace::PENDING,
            'kaesong' => PostPlace::REJECTED,
            'pyongyang' => PostPlace::CONFIRMED,
            'wonsan' => PostPlace::CONFIRMED,
        ], $post->mapPlaces()->orderBy('place')->pluck('status', 'place')->all());
    }

    public function test_map_shows_the_newest_three_public_posts_and_the_news_filter_paginates(): void
    {
        $posts = Post::factory()->for($this->news)->count(21)->create([
            'title' => 'Meeting in Pyongyang',
            'published_at' => now()->subDay(),
        ]);

        foreach ($posts as $post) {
            $post->mapPlaces()->sole()->decide(true);
        }

        $withdrawn = $posts->last();
        $withdrawn->delete();
        $extra = Post::factory()->for($this->news)->create(['title' => 'Latest news in Pyongyang', 'published_at' => now()->subHour()]);
        $extra->mapPlaces()->sole()->decide(true);
        $draft = Post::factory()->for($this->news)->unpublished()->create(['title' => 'Pyongyang draft']);
        $draft->mapPlaces()->sole()->decide(true);

        $this->get(route('geography', ['locale' => 'ro', 'place' => 'pyongyang']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('activePlace', 'pyongyang')
                ->where('centerOnPlace', true)
                ->has('placeNews', 3)
                ->where('placeNews.0.id', $extra->id)
                ->where('placeNews.0.publishedAt', $extra->published_at->toIso8601String())
                ->where('placeNews.1.id', $posts[19]->id)
                ->where('placeNews.2.id', $posts[18]->id));

        $feed = route('home', ['locale' => 'ro', 'place' => 'pyongyang']);
        $this->get($feed)->assertInertia(fn (Assert $page) => $page
            ->where('activePlace.name', 'Phenian')
            ->where('pagination.total', 21)
            ->where('pagination.nextPageUrl', $feed.'&page=2')
            ->where('posts.0.id', $extra->id));
        $this->get($feed.'&page=2')->assertInertia(fn (Assert $page) => $page
            ->has('posts', 1)
            ->where('posts.0.id', $posts[0]->id));
    }
}
