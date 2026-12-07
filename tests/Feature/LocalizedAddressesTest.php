<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocalizedAddressesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
    }

    public function test_the_language_in_the_address_decides_whatever_the_visitor_saved(): void
    {
        $this->withCookie('locale', 'ko')
            ->get('/de/glossary')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'de'));
    }

    public function test_an_unknown_language_is_not_found(): void
    {
        $this->get('/xx/glossary')->assertNotFound();
    }

    public function test_addresses_without_a_language_redirect_to_the_visitors_language(): void
    {
        $post = Post::factory()->for(Category::where('slug', 'news')->firstOrFail())->create();

        $this->withCookie('locale', 'fr')->get('/')->assertRedirect('/fr');
        $this->withCookie('locale', 'fr')->get('/glossary')->assertRedirect('/fr/glossary');
        $this->withCookie('locale', 'fr')->get("/posts/{$post->id}")->assertRedirect("/fr/posts/{$post->id}");
        // What the visitor was looking for stays in the address.
        $this->withCookie('locale', 'fr')->get('/?category=analysis&topic=nuclear')->assertRedirect('/fr?category=analysis&topic=nuclear');
    }

    public function test_links_between_pages_written_in_markdown_carry_the_language(): void
    {
        $this->get(route('about', ['locale' => 'ro']))
            ->assertInertia(fn (Assert $page) => $page->where('page.html', fn ($html) => str_contains((string) $html, 'href="/ro/team"')));
    }

    public function test_switching_the_language_keeps_the_page_and_what_was_asked_of_it(): void
    {
        $this->from(route('calendar', ['locale' => 'en', 'year' => 2027]))
            ->post(route('locale.update'), ['locale' => 'de'])
            ->assertRedirect('/de/calendar?year=2027');

        $this->from(route('glossary', ['locale' => 'ro']))
            ->post(route('locale.update'), ['locale' => 'ko'])
            ->assertRedirect('/ko/glossary');
    }

    public function test_pages_in_every_language_point_to_each_other(): void
    {
        $response = $this->get(route('glossary', ['locale' => 'ro']))->assertOk();

        $response->assertSee('<link rel="canonical" href="'.route('glossary', ['locale' => 'ro']).'">', false);

        foreach (array_keys(config('locales.supported')) as $locale) {
            $code = config("locales.hreflang.{$locale}", $locale);

            $response->assertSee('<link rel="alternate" hreflang="'.$code.'" href="'.route('glossary', ['locale' => $locale]).'">', false);
        }

        // The default language of the tests is English (phpunit.xml).
        $response->assertSee('<link rel="alternate" hreflang="x-default" href="'.route('glossary', ['locale' => 'en']).'">', false);
        $response->assertSee('hreflang="pt-BR"', false);
    }

    public function test_the_alternates_of_a_post_are_only_the_languages_it_exists_in(): void
    {
        $post = Post::factory()->for(Category::where('slug', 'news')->firstOrFail())->create(['language' => 'ko']);
        $post->translations()->create(['locale' => 'ro', 'title' => 'Un titlu']);

        $response = $this->get(route('posts.show', ['post' => $post, 'locale' => 'ro']))->assertOk();

        $response->assertSee('hreflang="ko" href="'.route('posts.show', ['post' => $post, 'locale' => 'ko']).'"', false);
        $response->assertSee('hreflang="ro" href="'.route('posts.show', ['post' => $post, 'locale' => 'ro']).'"', false);
        $response->assertDontSee('hreflang="de"', false);
    }

    public function test_a_post_in_a_language_it_was_not_translated_to_points_to_its_original(): void
    {
        $post = Post::factory()->for(Category::where('slug', 'news')->firstOrFail())->create(['language' => 'ko']);

        $this->get(route('posts.show', ['post' => $post, 'locale' => 'de']))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('posts.show', ['post' => $post, 'locale' => 'ko']).'">', false);
    }

    public function test_someone_who_arrives_in_a_language_from_a_link_is_not_asked_to_choose_one(): void
    {
        $this->get(route('home', ['locale' => 'de']))
            ->assertInertia(fn (Assert $page) => $page->where('languageChoice.chosen', true));
    }

    public function test_pages_without_a_language_in_the_address_have_no_alternates(): void
    {
        $this->get(route('search', ['locale' => 'en']))->assertDontSee('hreflang', false);
        $this->get(route('login'))->assertDontSee('hreflang', false);
    }
}
