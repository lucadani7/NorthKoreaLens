<?php

namespace Tests\Feature;

use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditorialRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_team_post_follows_the_editorial_rules(): void
    {
        $this->artisan('posts:lint')->assertSuccessful();
    }

    public function test_the_import_refuses_a_file_that_breaks_a_rule(): void
    {
        $this->seed(CategorySeeder::class);
        $file = tempnam(sys_get_temp_dir(), 'posts');
        file_put_contents($file, json_encode(['posts' => [[
            'key' => 'hyphen',
            'category' => 'society-culture',
            'en' => ['title' => 'Kim Il-sung', 'excerpt' => 'E.', 'body' => 'B.', 'editorial_note' => 'Sources:'],
        ]]]));

        $this->artisan('posts:import', ['file' => $file])
            ->expectsOutputToContain('[kim-hyphen]')
            ->expectsOutputToContain('Nothing was imported')
            ->assertFailed();

        $this->assertDatabaseMissing('posts', ['guid' => 'nklens:hyphen']);

        unlink($file);
    }
}
