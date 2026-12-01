<?php

namespace Tests\Feature;

use App\Models\MarketPriceProposal;
use App\Models\Post;
use App\Models\Source;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ScanMarketPricesTest extends TestCase
{
    use RefreshDatabase;

    private function report(): Post
    {
        $this->seed(CategorySeeder::class);
        $source = Source::factory()->create(['slug' => 'daily-nk', 'name' => 'Daily NK']);

        return Post::factory()->for($source)->create([
            'title' => 'Rice prices climb in North Korea',
            'original_url' => 'https://www.dailynk.com/english/example-report/',
            'source_published_at' => now(),
            // Long enough to count as the whole article, so the test needs no network.
            'body' => str_repeat('Background about the markets. ', 50)
                .'A kilogram of rice sold for 61,000 North Korean won at a market in Pyongyang on '.now()->subDays(3)->format('M. j').'. '
                .'Rice sold for 45,300 won at a market in Pyongyang on Nov. 22, 2026.',
        ]);
    }

    public function test_the_scan_proposes_new_prices_and_skips_known_ones(): void
    {
        $this->report();

        $this->artisan('market-prices:scan')->assertSuccessful();

        // 22 November 2026 is already in the data file.
        $this->assertSame(1, MarketPriceProposal::count());
        $proposal = MarketPriceProposal::firstOrFail();
        $this->assertSame([61000, 'pyongyang', 'rice', MarketPriceProposal::PENDING], [$proposal->price, $proposal->place, $proposal->item, $proposal->status]);
        $this->assertSame(45300, $proposal->previous_price);
        $this->assertContains('big-change', $proposal->flags);

        // A second scan does not add it again.
        $this->artisan('market-prices:scan')->assertSuccessful();
        $this->assertSame(1, MarketPriceProposal::count());
    }

    public function test_only_accepted_prices_reach_the_site(): void
    {
        $this->report();
        $this->artisan('market-prices:scan')->assertSuccessful();
        $proposal = MarketPriceProposal::firstOrFail();
        $count = function (): int {
            $found = 0;
            $this->get(route('market-prices'))->assertInertia(function (Assert $page) use (&$found) {
                $found = collect($page->toArray()['props']['observations'])->where('price', 61000)->count();
            });

            return $found;
        };

        $this->assertSame(0, $count());

        $proposal->accept();
        $this->assertSame(1, $count());

        $proposal->reject();
        $this->assertSame(0, $count());
    }

    public function test_the_scan_proposes_asiapress_survey_tables(): void
    {
        $this->seed(CategorySeeder::class);
        $source = Source::factory()->create(['slug' => 'asiapress', 'name' => 'ASIAPRESS']);

        Post::factory()->for($source)->create([
            'title' => 'Prices in North Korea are rising sharply',
            'original_url' => 'https://www.asiapress.org/rimjin-gang/2026/03/society-economy/prices/',
            'source_published_at' => now(),
            'body' => str_repeat('ASIAPRESS conducts surveys in North Hamgyong and Ryanggang. ', 30)
                .'2025/3/14 | 2026/3/6 | 2026/3/20 | Gasoline | 19,000 →45,000 →64,000 '
                .'| Diesel | 16,700 →42,000 →62,000',
        ]);

        $this->artisan('market-prices:scan')->assertSuccessful();

        $this->assertSame(2, MarketPriceProposal::count());
        $this->assertTrue(MarketPriceProposal::where('item', 'diesel')->exists());
        $this->assertTrue(MarketPriceProposal::where('item', 'gasoline')->exists());
        $proposal = MarketPriceProposal::where('item', 'gasoline')->firstOrFail();
        $this->assertSame(['north-provinces', 64000, '2026-03-20'], [
            $proposal->place,
            $proposal->price,
            $proposal->date->toDateString(),
        ]);
    }
}
