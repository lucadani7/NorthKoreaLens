<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Sources\SourceResource;
use App\Models\Category;
use App\Models\NewsEvent;
use App\Models\Post;
use App\Models\Source;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
    }

    public function test_guests_are_sent_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_regular_users_cannot_open_the_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_admins_can_open_every_section_of_the_panel(): void
    {
        $source = Source::factory()->create(['name' => 'Daily NK']);
        $post = Post::factory()->for($source)->create(['title' => 'Police officers clash at Hyesan Station']);

        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin')->assertOk();
        $this->get(SourceResource::getUrl('index'))->assertOk()->assertSee('Daily NK');
        $this->get(SourceResource::getUrl('edit', ['record' => $source]))
            ->assertOk()
            ->assertSee('Logo');
        $this->get(PostResource::getUrl('index'))->assertOk()->assertSee('Police officers clash at Hyesan Station');
        $this->get(PostResource::getUrl('create'))->assertOk();
        $this->get(PostResource::getUrl('edit', ['record' => $post]))->assertOk();
        $this->get(CategoryResource::getUrl('index'))->assertOk()->assertSee('propaganda');
    }

    public function test_admins_can_open_a_deleted_post_to_restore_it(): void
    {
        $post = Post::factory()->create();
        $post->delete();

        $this->actingAs(User::factory()->admin()->create())
            ->get(PostResource::getUrl('edit', ['record' => $post]))
            ->assertOk();
    }

    public function test_admins_can_upload_an_image_for_a_post(): void
    {
        $disk = Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => 'A post with an uploaded image',
                'category_id' => Category::where('slug', 'news')->value('id'),
                'language' => 'en',
                'image_upload' => UploadedFile::fake()->image('article.jpg'),
                'translations' => [],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::where('title', 'A post with an uploaded image')->firstOrFail();

        $this->assertStringStartsWith('/storage/post-images/', $post->image_url);
        $disk->assertExists(str_replace('/storage/', '', $post->image_url));
    }

    public function test_admins_can_assign_and_remove_a_news_event(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $news = Category::where('slug', 'news')->firstOrFail();
        $post = Post::factory()->for($news)->create();
        $event = NewsEvent::create(['title' => 'Shipyard visit']);

        Livewire::test(EditPost::class, ['record' => $post->id])
            ->assertFormFieldIsVisible('news_event_id')
            ->fillForm(['news_event_id' => $event->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($event->id, $post->refresh()->news_event_id);

        Livewire::test(EditPost::class, ['record' => $post->id])
            ->fillForm(['news_event_id' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($post->refresh()->news_event_id);
    }

    public function test_the_make_admin_command_grants_and_revokes_access(): void
    {
        $user = User::factory()->create(['email' => 'luca@example.com']);

        $this->artisan('users:make-admin', ['email' => 'Luca@Example.com'])->assertSuccessful();
        $this->assertTrue($user->fresh()->is_admin);

        $this->artisan('users:make-admin', ['email' => 'luca@example.com', '--revoke' => true])->assertSuccessful();
        $this->assertFalse($user->fresh()->is_admin);
    }

    public function test_the_make_admin_command_fails_for_unknown_emails(): void
    {
        $this->artisan('users:make-admin', ['email' => 'nobody@example.com'])->assertFailed();
    }

    public function test_is_admin_cannot_be_mass_assigned(): void
    {
        $user = User::create([
            'name' => 'Someone',
            'email' => 'someone@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $this->assertFalse((bool) $user->fresh()->is_admin);
    }
}
