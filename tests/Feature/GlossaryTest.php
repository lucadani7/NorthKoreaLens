<?php

namespace Tests\Feature;

use App\Glossary\Glossary;
use App\Models\Category;
use App\Models\Post;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GlossaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
    }

    public function test_the_glossary_is_public_and_lists_every_term(): void
    {
        $this->get(route('glossary'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('glossary')
                ->has('terms', count(Glossary::terms()))
                ->where('page.slug', 'glossary')
                ->where('activeCategory', 'glossary')
            );
    }

    public function test_terms_are_shown_in_the_visitor_language(): void
    {
        $this->withCookie('locale', 'ro')
            ->get(route('glossary'))
            ->assertInertia(function (Assert $page) {
                $terms = collect($page->toArray()['props']['terms'])->keyBy('key');

                $this->assertSame('Phenian', $terms['pyongyang']['name']);
                $this->assertSame('평양', $terms['pyongyang']['korean']);
                $this->assertContains('Pyongyang', $terms['pyongyang']['avoid']);
                $this->assertStringContainsString('Coreei de Nord', $terms['pyongyang']['description']);
            });
    }

    public function test_the_spelling_the_press_uses_is_shown_beside_ours(): void
    {
        foreach (['ro' => 'Kim Young Sook', 'ru' => null] as $locale => $press) {
            $this->withCookie('locale', $locale)
                ->get(route('glossary'))
                ->assertInertia(function (Assert $page) use ($press) {
                    $terms = collect($page->toArray()['props']['terms'])->keyBy('key');

                    $this->assertSame($press, $terms['kim-yong-suk']['press']);
                });
        }
    }

    public function test_the_name_at_birth_is_shown_when_it_differs(): void
    {
        $this->withCookie('locale', 'ro')
            ->get(route('glossary'))
            ->assertInertia(function (Assert $page) {
                $terms = collect($page->toArray()['props']['terms'])->keyBy('key');

                $this->assertSame('Kim Song Ju', $terms['kim-il-sung']['birthName']);
                $this->assertSame('Iuri Irsenovici Kim', $terms['kim-jong-il']['birthName']);
                $this->assertNull($terms['kim-jong-un']['birthName']);
            });
    }

    public function test_the_korean_name_is_not_repeated_for_korean_readers(): void
    {
        $this->withCookie('locale', 'ko')
            ->get(route('glossary'))
            ->assertInertia(function (Assert $page) {
                $terms = collect($page->toArray()['props']['terms'])->keyBy('key');

                $this->assertSame('평양', $terms['pyongyang']['name']);
                $this->assertNull($terms['pyongyang']['korean']);
            });
    }

    public function test_terms_are_sorted_alphabetically_in_the_visitor_language(): void
    {
        $this->withCookie('locale', 'en')
            ->get(route('glossary'))
            ->assertInertia(function (Assert $page) {
                $names = collect($page->toArray()['props']['terms'])->pluck('name')->all();
                $sorted = $names;
                sort($sorted, SORT_STRING | SORT_FLAG_CASE);

                $this->assertSame($sorted, $names);
            });
    }

    public function test_a_post_gets_the_glossary_terms_it_names_in_order(): void
    {
        $post = Post::factory()->ownContent()
            ->for(Category::where('slug', 'society-culture')->firstOrFail())
            ->create([
                'title' => 'A walk in Pyongyang',
                'body' => "The ideology is called Juche.\n\nIn Pyongyang, juche is everywhere.",
                'language' => 'en',
            ]);
        $post->translations()->create(['locale' => 'ro', 'title' => 'Plimbare', 'body' => 'O plimbare prin Phenian.']);

        $this->get(route('posts.show', $post))
            ->assertInertia(fn (Assert $page) => $page
                ->where('glossary.0.key', 'juche')
                ->where('glossary.1.key', 'pyongyang')
                ->has('glossary', 2)
            );

        $this->withCookie('locale', 'ro')
            ->get(route('posts.show', $post))
            ->assertInertia(fn (Assert $page) => $page
                ->where('glossary.0.key', 'pyongyang')
                ->where('glossary.0.name', 'Phenian')
                ->has('glossary', 1)
            );
    }

    public function test_every_term_has_a_unique_key(): void
    {
        $keys = array_column(Glossary::terms(), 'key');

        $this->assertSame(array_unique($keys), $keys);
    }
}
