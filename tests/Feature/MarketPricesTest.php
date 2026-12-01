<?php

namespace Tests\Feature;

use App\Markets\MarketPrices;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MarketPricesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
    }

    public function test_the_page_is_public_and_lists_every_value(): void
    {
        $this->get(route('market-prices'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('market-prices')
                ->where('page.slug', 'market-prices')
                ->where('activeCategory', 'market-prices')
                ->has('observations', count(MarketPrices::fromFile()->list('observations')))
                ->has('items', 6)
            );
    }

    public function test_values_are_in_date_order_and_names_in_the_visitor_language(): void
    {
        $this->withCookie('locale', 'ro')
            ->get(route('market-prices'))
            ->assertInertia(function (Assert $page) {
                $props = $page->toArray()['props'];
                $dates = array_column($props['observations'], 'date');
                $sorted = $dates;
                sort($sorted);

                $this->assertSame($sorted, $dates);
                $this->assertSame('Phenian', collect($props['places'])->firstWhere('key', 'pyongyang')['name']);
                $this->assertSame('Orez', collect($props['items'])->firstWhere('key', 'rice')['name']);
            });
    }

    public function test_the_data_file_is_complete(): void
    {
        $this->assertSame([], MarketPrices::fromFile()->problems(array_keys(config('locales.supported'))));
    }

    public function test_problems_in_the_data_are_reported(): void
    {
        $problems = (new MarketPrices([
            'items' => [['key' => 'rice', 'unit' => 'bag', 'names' => ['en' => 'Rice']]],
            'places' => [['key' => 'pyongyang', 'names' => ['en' => 'Pyongyang']]],
            'sources' => [['key' => 'a', 'name' => 'Daily NK', 'title' => 'T', 'url' => 'http://example.com']],
            'observations' => [
                ['date' => '2026-02-30', 'place' => 'pyongyang', 'item' => 'rice', 'price' => 100, 'source' => 'a'],
                ['date' => '2026-03-01', 'place' => 'wonsan', 'item' => 'rice', 'price' => -5, 'source' => 'b'],
            ],
        ]))->problems(['en', 'ro']);

        $this->assertContains('items.rice: unknown unit, use one of kg, usd, cny.', $problems);
        $this->assertContains('items.rice: the ro name is missing.', $problems);
        $this->assertContains('sources.a: the address must start with https://.', $problems);
        $this->assertContains('observations.0 (2026-02-30): the date must be YYYY-MM-DD.', $problems);
        $this->assertContains('observations.1 (2026-03-01): unknown place "wonsan".', $problems);
        $this->assertContains('observations.1 (2026-03-01): unknown source "b".', $problems);
        $this->assertContains('observations.1 (2026-03-01): the price must be a whole number of won above 0.', $problems);
    }
}
