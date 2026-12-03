<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
        // 1 December 2026 in Seoul: a day with nothing in the calendar.
        Carbon::setTestNow(Carbon::parse('2026-12-01 12:00', 'Asia/Seoul'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_the_calendar_is_public_and_shows_the_current_year(): void
    {
        $this->get(route('calendar'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('calendar')
                ->where('page.slug', 'calendar')
                ->where('activeCategory', 'calendar')
                ->where('year', 2026)
                ->where('items', fn ($items) => count($items) > 50)
                ->where('timeline.0.key', 'hunminjeongeum')
                ->where('timeline.0.original.lunarMonth', 9)
            );
    }

    public function test_a_day_with_nothing_points_to_the_next_one(): void
    {
        $this->get(route('calendar'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('today.today.date.date', '2026-12-01')
                ->has('today.today.items', 0)
                ->where('today.next.date.date', '2026-12-07')
                ->where('today.next.inDays', 6)
            );
    }

    public function test_another_year_shows_the_juche_year_and_unknown_years_are_not_found(): void
    {
        $this->get(route('calendar', ['year' => 1950]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('year', 1950)
                ->where('items.0.date.juche', 39)
            );

        $this->get(route('calendar', ['year' => 1800]))->assertNotFound();
        $this->get(route('calendar', ['year' => 2200]))->assertNotFound();
    }

    public function test_entries_are_shown_in_the_visitor_language_with_south_korean_days_off(): void
    {
        $this->withCookie('locale', 'ro')
            ->get(route('calendar', ['year' => 2027]))
            ->assertInertia(function (Assert $page) {
                $seollal = collect($page->toArray()['props']['items'])->firstWhere('key', 'seollal');

                $this->assertSame('Seollal (Anul Nou lunar)', $seollal['name']);
                $this->assertSame('2027-02-07', $seollal['date']['date']);
                $this->assertSame(['2027-02-06', '2027-02-07', '2027-02-08'], $seollal['daysOff']);
                $this->assertSame(['2027-02-09'], $seollal['substitutes']);
            });
    }

    public function test_entries_link_to_our_published_articles(): void
    {
        $post = Post::factory()->ownContent()
            ->for(Category::where('slug', 'society-culture')->firstOrFail())
            ->create([
                'guid' => 'nklens:uss-pueblo',
                'title' => 'A US Navy ship is still in service',
                'language' => 'en',
                'published_at' => now()->subDay(),
            ]);

        $this->get(route('calendar', ['year' => 2027]))
            ->assertInertia(function (Assert $page) use ($post) {
                $pueblo = collect($page->toArray()['props']['items'])->firstWhere('key', 'uss-pueblo');

                $this->assertSame([['id' => $post->id, 'title' => 'A US Navy ship is still in service']], $pueblo['posts']);
                $this->assertSame(59, $pueblo['years']);
            });
    }

    public function test_the_home_page_shows_today_in_the_calendar_on_its_first_page_only(): void
    {
        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('calendarToday.today.date.date', '2026-12-01')
                ->where('calendarToday.next.date.date', '2026-12-07')
            );

        $this->get(route('home', ['category' => 'society-culture']))
            ->assertInertia(fn (Assert $page) => $page->where('calendarToday', null));
    }
}
