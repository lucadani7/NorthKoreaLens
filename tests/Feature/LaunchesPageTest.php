<?php

namespace Tests\Feature;

use App\Models\LaunchEvent;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LaunchesPageTest extends TestCase
{
    use RefreshDatabase;

    private function launch(string $key, array $values = []): LaunchEvent
    {
        return LaunchEvent::create([
            'key' => $key,
            'launched_on' => substr($key, 0, 10),
            'type' => 'srbm',
            'status' => LaunchEvent::CONFIRMED,
            'sources' => [['name' => 'Joint Chiefs of Staff', 'url' => 'https://www.jcs.mil.kr/x', 'role' => 'official']],
            ...$values,
        ]);
    }

    public function test_the_page_lists_the_launches_and_counts_the_days(): void
    {
        $this->seed(CategorySeeder::class);
        $this->travelTo('2026-12-06 12:00:00');
        $this->launch('2026-10-31');
        $this->launch('2026-11-04', ['type' => 'unidentified', 'status' => LaunchEvent::CLAIMED]);
        $this->launch('2026-09-01', ['status' => LaunchEvent::RETRACTED, 'retracted_at' => now()]);

        $this->get(route('launches'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('launches')
                ->where('page.slug', 'launches')
                ->where('activeCategory', 'missiles-nuclear-program')
                ->where('launchCounter.days', 36)
                ->where('counter.days', 36)
                ->where('counter.lastBallisticOn', '2026-10-31')
                ->where('counter.lastAnyOn', '2026-11-04')
                ->has('launches', 2)
                ->where('launches.0.key', '2026-11-04')
                ->where('launches.0.counted', false)
                ->where('launches.1.counted', true)
            );
    }

    public function test_the_counter_is_empty_without_a_confirmed_ballistic_launch(): void
    {
        $this->seed(CategorySeeder::class);

        $this->get(route('launches'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('counter.days', null)
                ->has('launches', 0)
            );
    }
}
