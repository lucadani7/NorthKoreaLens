<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\NewsEvent;
use App\Models\Post;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GroupNewsEventsTest extends TestCase
{
    use RefreshDatabase;

    private const TITLE = 'North Korea opens a new hospital in Pyongyang';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
    }

    public function test_archive_reports_are_grouped_using_source_dates_and_appear_on_the_site(): void
    {
        $first = $this->report(sourceDate: '2021-06-01', publishedDate: '2021-06-10');
        $second = $this->report(sourceDate: '2021-06-02', publishedDate: '2022-01-01');
        $repeat = $this->report(sourceDate: '2021-07-14', publishedDate: '2022-01-01');
        $analysis = $this->report(sourceDate: '2021-06-01', publishedDate: '2021-06-10', section: 'analysis');

        $this->artisan('news:group-events')->assertSuccessful();
        $this->artisan('news:group-events')->assertSuccessful();

        $event = NewsEvent::sole();
        $this->assertTrue($event->is_automatic);
        $this->assertSame($event->id, $first->refresh()->news_event_id);
        $this->assertSame($event->id, $second->refresh()->news_event_id);
        $this->assertNull($repeat->refresh()->news_event_id);
        $this->assertNull($analysis->refresh()->news_event_id);

        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
            ->has('events', 1)
            ->where('events.0.title', self::TITLE)
            ->has('events.0.posts', 2)
        );

        $third = $this->report(sourceDate: '2021-06-02', publishedDate: '2022-01-01');
        $first->update(['news_event_id' => null]);

        $this->artisan('news:group-events --recent')->assertSuccessful();

        $this->assertSame($event->id, $third->refresh()->news_event_id);
        $this->assertNull($first->refresh()->news_event_id);
    }

    public function test_existing_editorial_groups_and_unpublished_posts_are_left_alone(): void
    {
        $manual = NewsEvent::create(['title' => 'Editorial event']);
        $grouped = $this->report('2021-06-01', '2021-06-01');
        $grouped->update(['news_event_id' => $manual->id]);
        $draft = $this->report('2021-06-01', null);
        $standalone = $this->report('2021-06-02', '2021-06-02');

        $this->artisan('news:group-events')->assertSuccessful();

        $this->assertSame($manual->id, NewsEvent::sole()->id);
        $this->assertSame($manual->id, $grouped->refresh()->news_event_id);
        $this->assertNull($draft->refresh()->news_event_id);
        $this->assertNull($standalone->refresh()->news_event_id);
    }

    public function test_different_headlines_need_corroborating_excerpts(): void
    {
        $excerpt = 'Doctors at the new hospital in Pyongyang started treating patients after officials opened the building on Monday.';
        $first = $this->report('2021-06-01', '2021-06-01');
        $first->update(['excerpt' => $excerpt]);

        $second = $this->report('2021-06-01', '2021-06-01');
        $second->update([
            'title' => 'North Korea opens new hospital for patients in Pyongyang',
            'excerpt' => $excerpt,
        ]);

        $unrelated = $this->report('2021-06-01', '2021-06-01');
        $unrelated->update([
            'title' => 'North Korea opens another hospital in Pyongyang',
            'excerpt' => 'The construction project has attracted funding from Chinese companies that expect the clinic to open next year.',
        ]);

        $this->artisan('news:group-events')->assertSuccessful();

        $this->assertSame(NewsEvent::sole()->id, $first->refresh()->news_event_id);
        $this->assertSame($first->news_event_id, $second->refresh()->news_event_id);
        $this->assertNull($unrelated->refresh()->news_event_id);
    }

    private function report(string $sourceDate, ?string $publishedDate, string $section = 'news'): Post
    {
        return Post::factory()->for(Category::where('slug', $section)->firstOrFail())->create([
            'title' => self::TITLE,
            'language' => 'en',
            'source_published_at' => $sourceDate,
            'published_at' => $publishedDate,
        ]);
    }
}
