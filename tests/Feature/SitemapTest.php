<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
    }

    public function test_robots_txt_allows_everything_and_names_the_sitemap(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Sitemap: '.route('sitemap'), false);
    }

    public function test_the_index_lists_the_pages_and_a_file_for_every_thousand_posts(): void
    {
        Post::factory()->count(2)->for(Category::where('slug', 'news')->firstOrFail())->create();

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.route('sitemap.pages').'</loc>', false)
            ->assertSee('<loc>'.route('sitemap.posts', ['page' => 1]).'</loc>', false)
            ->assertDontSee(route('sitemap.posts', ['page' => 2]), false);
    }

    public function test_the_pages_file_has_every_page_in_every_language(): void
    {
        $response = $this->get(route('sitemap.pages'))->assertOk();

        foreach (array_keys(config('locales.supported')) as $locale) {
            $response->assertSee('<loc>'.route('glossary', ['locale' => $locale]).'</loc>', false);
            $response->assertSee('<loc>'.route('home', ['locale' => $locale]).'</loc>', false);
        }

        // Each address lists all the languages of the page, itself included.
        $response->assertSee('<xhtml:link rel="alternate" hreflang="pt-BR" href="'.route('glossary', ['locale' => 'pt']).'"/>', false);
        // The sections are pages of their own; News is the home page.
        $response->assertSee('<loc>'.route('home', ['category' => 'analysis', 'locale' => 'de']).'</loc>', false);
        $response->assertDontSee('category=news', false);
    }

    public function test_posts_are_listed_in_the_languages_they_exist_in_and_drafts_are_not(): void
    {
        $category = Category::where('slug', 'news')->firstOrFail();
        $post = Post::factory()->for($category)->create(['language' => 'ko']);
        $post->translations()->create(['locale' => 'ro', 'title' => 'Un titlu']);
        $draft = Post::factory()->for($category)->unpublished()->create();

        $response = $this->get(route('sitemap.posts', ['page' => 1]))->assertOk();

        $response->assertSee('<loc>'.route('posts.show', ['post' => $post, 'locale' => 'ko']).'</loc>', false);
        $response->assertSee('<loc>'.route('posts.show', ['post' => $post, 'locale' => 'ro']).'</loc>', false);
        $response->assertDontSee('<loc>'.route('posts.show', ['post' => $post, 'locale' => 'de']).'</loc>', false);
        $response->assertDontSee(route('posts.show', ['post' => $draft, 'locale' => 'en']), false);
    }

    public function test_a_file_of_posts_that_does_not_exist_is_not_found(): void
    {
        $this->get(route('sitemap.posts', ['page' => 3]))->assertNotFound();
    }
}
