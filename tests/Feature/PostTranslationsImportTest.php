<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Source;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostTranslationsImportTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
        $this->dir = sys_get_temp_dir().'/nklens-translations-'.uniqid();
        mkdir($this->dir);
    }

    private function rodongPost(): Post
    {
        $source = Source::factory()->stateMedia()->create(['feed_format' => 'rodong']);

        return Post::factory()->create([
            'source_id' => $source->id,
            'language' => 'en',
            'title' => 'New Houses Built',
            'excerpt' => 'New houses were built.',
            'editorial_note' => 'This report comes exclusively from Rodong Sinmun.',
        ]);
    }

    public function test_rodong_posts_missing_translations_are_exported(): void
    {
        $post = $this->rodongPost();
        $post->translations()->create(['locale' => 'ro', 'title' => 'Case noi', 'excerpt' => 'Au fost construite case noi.', 'editorial_note' => 'Notă']);
        Post::factory()->create(['source_id' => Source::factory()]);

        $this->artisan('posts:export-texts', ['file' => $this->dir.'/export.json'])->assertSuccessful();

        $posts = json_decode(file_get_contents($this->dir.'/export.json'), true)['posts'];
        $this->assertCount(1, $posts);
        $this->assertSame($post->id, $posts[0]['id']);
        $this->assertSame('New houses were built.', $posts[0]['en']['excerpt']);
        $this->assertNotContains('ro', $posts[0]['missing']);
        $this->assertContains('de', $posts[0]['missing']);
        $this->assertNotContains('en', $posts[0]['missing']);
    }

    public function test_translations_are_imported_without_touching_missing_fields(): void
    {
        $post = $this->rodongPost();
        $post->translations()->create(['locale' => 'ro', 'title' => 'Case noi']);

        file_put_contents($this->dir.'/import.json', json_encode(['posts' => [[
            'id' => $post->id,
            'ro' => ['excerpt' => 'Au fost construite case noi.'],
            'de' => ['title' => 'Neue Häuser gebaut', 'excerpt' => 'Es wurden neue Häuser gebaut.'],
            'fr' => ['excerpt' => 'Sans titre, donc ignoré.'],
        ]]]));

        $this->artisan('posts:import-translations', ['file' => $this->dir.'/import.json'])->assertSuccessful();

        $this->assertSame('Case noi', $post->translationFor('ro')->title);
        $this->assertSame('Au fost construite case noi.', $post->translationFor('ro')->excerpt);
        $this->assertSame('Es wurden neue Häuser gebaut.', $post->translationFor('de')->excerpt);
        $this->assertNull($post->translationFor('fr'));
    }
}
