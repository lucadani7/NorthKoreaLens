<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryMergeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
    }

    public function test_existing_posts_from_merged_sections_move_to_society_and_culture(): void
    {
        $legacyCategories = collect(Category::MERGED_SECTION_SLUGS)
            ->mapWithKeys(fn (string $slug) => [$slug => Category::create(['slug' => $slug])]);
        $posts = $legacyCategories->map(
            fn (Category $category) => Post::factory()->for($category)->create(),
        );

        $migration = require database_path('migrations/2026_12_03_000001_merge_society_culture_categories.php');
        $migration->up();

        $societyCulture = Category::where('slug', Category::SOCIETY_CULTURE)->firstOrFail();

        foreach ($posts as $post) {
            $this->assertSame($societyCulture->id, $post->fresh()->category_id);
        }

        $this->assertFalse(Category::whereIn('slug', Category::MERGED_SECTION_SLUGS)->exists());
    }
}
