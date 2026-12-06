<?php

namespace Tests\Feature;

use App\Models\LaunchEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaunchEventTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function entry(array $overrides = []): array
    {
        return [
            'key' => 'test-launch',
            'launched_on' => '2026-12-01',
            'type' => 'srbm',
            'status' => 'confirmed',
            'sources' => [['name' => 'Japan Ministry of Defense', 'url' => 'https://www.mod.go.jp/x.pdf', 'role' => 'official']],
            ...$overrides,
        ];
    }

    public function test_the_data_file_is_valid_and_imports_without_duplicates(): void
    {
        $file = json_decode((string) file_get_contents(database_path('data/launches/launches.json')), true);
        $this->assertNotEmpty($file['launches']);

        foreach ($file['launches'] as $entry) {
            $this->assertSame([], LaunchEvent::problems($entry), (string) $entry['key']);
        }

        $this->artisan('launches:import')->assertSuccessful();
        $this->assertSame(count($file['launches']), LaunchEvent::count());

        $this->artisan('launches:import')->assertSuccessful();
        $this->assertSame(count($file['launches']), LaunchEvent::count());
    }

    public function test_a_confirmed_launch_needs_an_official_source_or_two_outlets(): void
    {
        $media = fn (string $name) => ['name' => $name, 'url' => 'https://example.com/'.$name, 'role' => 'media'];

        $this->assertSame([], LaunchEvent::problems($this->entry()));
        $this->assertCount(1, LaunchEvent::problems($this->entry(['sources' => [$media('A')]])));
        // The same outlet twice is one outlet.
        $this->assertCount(1, LaunchEvent::problems($this->entry(['sources' => [$media('A'), $media('A')]])));
        $this->assertSame([], LaunchEvent::problems($this->entry(['sources' => [$media('A'), $media('B')]])));
        // A launch that is only reported can rest on one source.
        $this->assertSame([], LaunchEvent::problems($this->entry(['status' => 'reported', 'sources' => [$media('A')]])));
    }

    public function test_the_file_checker_rejects_bad_entries(): void
    {
        $this->assertNotEmpty(LaunchEvent::problems($this->entry(['type' => 'laser'])));
        $this->assertNotEmpty(LaunchEvent::problems($this->entry(['launched_on' => '1 December'])));
        $this->assertNotEmpty(LaunchEvent::problems($this->entry(['sources' => []])));
        $this->assertNotEmpty(LaunchEvent::problems($this->entry(['key' => 'Bad Key'])));
        $this->assertNotEmpty(LaunchEvent::problems($this->entry([
            'sources' => [['name' => 'KCNA', 'url' => 'http://www.kcna.kp/en', 'role' => 'official']],
        ])));
        $this->assertNotEmpty(LaunchEvent::problems($this->entry([
            'sources' => [['name' => 'KCNA', 'url' => 'https://www.kcna.kp/en/article', 'role' => 'official']],
        ])));
    }

    public function test_only_confirmed_ballistic_launches_that_are_not_excluded_reset_the_counter(): void
    {
        $values = fn (array $overrides) => $this->entry($overrides);

        LaunchEvent::create($values(['key' => 'a-ballistic', 'launched_on' => '2026-10-31', 'type' => 'ballistic']));
        LaunchEvent::create($values(['key' => 'b-cruise', 'launched_on' => '2026-11-10', 'type' => 'cruise']));
        LaunchEvent::create($values(['key' => 'c-claimed', 'launched_on' => '2026-11-11', 'type' => 'srbm', 'status' => 'claimed']));
        LaunchEvent::create($values(['key' => 'd-failed', 'launched_on' => '2026-11-12', 'type' => 'srbm', 'excluded_from_counter' => true]));
        LaunchEvent::create($values(['key' => 'f-reported', 'launched_on' => '2026-11-14', 'type' => 'srbm', 'status' => 'reported']));
        LaunchEvent::create($values(['key' => 'e-retracted', 'launched_on' => '2026-11-13', 'type' => 'srbm', 'status' => 'retracted']));

        $this->assertSame('a-ballistic', LaunchEvent::lastCounted()?->key);
        // The last launch of any kind ignores what was retracted and what is only reported.
        $this->assertSame('d-failed', LaunchEvent::lastOfAnyKind()?->key);
    }

    public function test_confirming_and_retracting_change_the_counter(): void
    {
        $launch = LaunchEvent::create($this->entry(['status' => 'reported', 'type' => 'srbm']));
        $this->assertNull(LaunchEvent::lastCounted());

        $launch->confirm();
        $this->assertSame($launch->id, LaunchEvent::lastCounted()?->id);
        $this->assertNotNull($launch->fresh()?->confirmed_at);

        $launch->retract();
        $this->assertNull(LaunchEvent::lastCounted());
        $this->assertNotNull($launch->fresh()?->retracted_at);
    }
}
