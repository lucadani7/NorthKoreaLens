<?php

namespace Tests\Feature;

use App\Launches\LaunchHeadline;
use App\Models\LaunchEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ScanLaunchesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->travelTo('2026-12-06 10:00:00');
    }

    private function rss(string $title, string $link, string $minutesAgo = '2'): string
    {
        $date = now()->subMinutes((int) $minutesAgo)->toRfc7231String();

        return "<?xml version=\"1.0\"?><rss version=\"2.0\"><channel><item><title><![CDATA[{$title}]]></title><link>{$link}</link><pubDate>{$date}</pubDate></item></channel></rss>";
    }

    /** @param  array<string, string>  $feeds  Feed address => body */
    private function fakeFeeds(array $feeds): void
    {
        // Each call starts from a clean fake: the first stub that matches wins, so old ones must go.
        app()->forgetInstance(Factory::class);
        Http::clearResolvedInstances();
        Http::fake($feeds + ['*' => Http::response('', 404)]);
    }

    public function test_the_headlines_of_launch_reports_are_recognised(): void
    {
        $this->assertSame('ballistic', LaunchHeadline::type('N. Korea fires ballistic missile toward East Sea: JCS'));
        $this->assertSame('ballistic', LaunchHeadline::type('N. Korea fires 2 ballistic missiles into East Sea'));
        $this->assertSame('cruise', LaunchHeadline::type('N. Korea launches cruise missiles toward Yellow Sea'));
        $this->assertSame('unidentified', LaunchHeadline::type('N. Korea fires unidentified missile'));
        $this->assertSame('ballistic', LaunchHeadline::type('北朝鮮が弾道ミサイルを発射 防衛省'));
        $this->assertSame('unidentified', LaunchHeadline::type('北朝鮮 ミサイルの可能性があるものを発射'));
    }

    public function test_other_news_is_not_a_launch_report(): void
    {
        foreach ([
            'South Korea tests Hyunmoo missile',
            'N. Korea warns of response to missile defense drills',
            'U.S., S. Korea, Japan hold missile defense exercise after N. Korea fires',
            'N. Korea says it test-fired new missile, KCNA reports',
            'N. Korea launches satellite',
            'Kim Jong-un inspects missile factory',
            'N. Korea to hold party meeting',
            '北朝鮮 ミサイル発射に備え 迎撃態勢',
            '韓国 ミサイル発射実験に成功',
        ] as $title) {
            $this->assertNull(LaunchHeadline::type($title), $title);
        }
    }

    public function test_headlines_that_outlets_really_ran_are_sorted_correctly(): void
    {
        // Taken from Yonhap and its partners' coverage of launches in 2025 and 2026, and from the live feed.
        $launches = [
            'N. Korea fires suspected short-range ballistic missile toward East Sea: JCS' => 'ballistic',
            'N. Korea fires multiple ballistic missiles toward East Sea: JCS' => 'ballistic',
            'N. Korea fires ballistic missile amid tensions over DMZ mine blast' => 'ballistic',
            'N. Korea fires short-range ballistic missiles in back-to-back launch' => 'ballistic',
            'North Korea fires projectiles including ballistic missile into Yellow Sea, Seoul says' => 'ballistic',
            'NK fires apparent 1 long-range missile into East Sea: S. Korean military' => 'unidentified',
            'N. Korea fires unidentified projectile eastward: S. Korean military' => 'unidentified',
            'N. Korea conducts another missile launch ahead of key S. Korea-US military drills' => 'unidentified',
            'N. Korea fires ballistic missile after new U.S. sanctions' => 'ballistic',
            'N. Korea fires strategic cruise missiles, possibly from nuclear attack submarine' => 'cruise',
        ];

        foreach ($launches as $title => $type) {
            $this->assertSame($type, LaunchHeadline::type($title), $title);
        }

        foreach ([
            'N. Korea appears to be nearing exterior completion of nuclear-powered sub: lawmaker',
            'S. Korea, U.S. to hold strategic talks on N.K. nuclear deterrence next week',
            '(2nd LD) Ex-President Yoon gets reduced 23-yr term over N.K. drone incursion charges',
            'S. Korea, U.S., Japan stage missile defense drill after N. Korea fires missile',
            'N. Korea says it test-fired new anti-aircraft missile, conducted long-range cruise missile drill',
            '北朝鮮 キム総書記 国賓訪問終え帰国“訪問は成功裏に終了”',
            'ロシア“北朝鮮が軍事支援一時停止”情報「でっちあげ」と否定',
        ] as $title) {
            $this->assertNull(LaunchHeadline::type($title), $title);
        }
    }

    public function test_one_outlet_adds_a_reported_launch(): void
    {
        $this->fakeFeeds([
            'en.yna.co.kr/*' => Http::response($this->rss('N. Korea fires ballistic missile toward East Sea: JCS', 'https://en.yna.co.kr/view/AEN1')),
        ]);

        $this->artisan('nk-alert:scan')->assertSuccessful();

        $launch = LaunchEvent::sole();
        $this->assertSame(LaunchEvent::REPORTED, $launch->status);
        $this->assertSame('ballistic', $launch->type);
        $this->assertSame('2026-12-06', $launch->launched_on->toDateString());
        $this->assertSame('Yonhap', $launch->sources[0]['name']);
    }

    public function test_a_second_outlet_confirms_the_launch_on_its_own(): void
    {
        $this->fakeFeeds(['en.yna.co.kr/*' => Http::response($this->rss('N. Korea fires ballistic missile toward East Sea: JCS', 'https://en.yna.co.kr/view/AEN1'))]);
        $this->artisan('nk-alert:scan')->assertSuccessful();

        $this->travel(5)->minutes();
        $this->fakeFeeds([
            'en.yna.co.kr/*' => Http::response($this->rss('N. Korea fires ballistic missile toward East Sea: JCS', 'https://en.yna.co.kr/view/AEN1')),
            'www.nhk.or.jp/*' => Http::response($this->rss('北朝鮮が弾道ミサイルを発射', 'https://news.web.nhk/newsweb/na/na-k1', '1')),
        ]);
        $this->artisan('nk-alert:scan')->assertSuccessful();

        $launch = LaunchEvent::sole();
        $this->assertSame(LaunchEvent::CONFIRMED, $launch->status);
        $this->assertCount(2, $launch->sources);
    }

    public function test_the_kill_switch_keeps_the_launch_waiting_for_a_person(): void
    {
        config(['launch_alert.auto_confirm' => false]);
        $this->fakeFeeds([
            'en.yna.co.kr/*' => Http::response($this->rss('N. Korea fires ballistic missile toward East Sea: JCS', 'https://en.yna.co.kr/view/AEN1')),
            'www.nhk.or.jp/*' => Http::response($this->rss('北朝鮮が弾道ミサイルを発射', 'https://news.web.nhk/newsweb/na/na-k1')),
        ]);

        $this->artisan('nk-alert:scan')->assertSuccessful();

        $this->assertSame(LaunchEvent::REPORTED, LaunchEvent::sole()->status);
    }

    public function test_a_late_second_report_does_not_confirm(): void
    {
        $this->fakeFeeds(['en.yna.co.kr/*' => Http::response($this->rss('N. Korea fires ballistic missile toward East Sea: JCS', 'https://en.yna.co.kr/view/AEN1'))]);
        $this->artisan('nk-alert:scan')->assertSuccessful();

        $this->travel(40)->minutes();
        $this->fakeFeeds(['www.nhk.or.jp/*' => Http::response($this->rss('北朝鮮が弾道ミサイルを発射', 'https://news.web.nhk/newsweb/na/na-k1', '1'))]);
        $this->artisan('nk-alert:scan')->assertSuccessful();

        $this->assertSame(LaunchEvent::REPORTED, LaunchEvent::sole()->status);
    }

    public function test_old_reports_and_unrelated_news_add_nothing(): void
    {
        $this->fakeFeeds([
            'en.yna.co.kr/*' => Http::response($this->rss('N. Korea fires ballistic missile toward East Sea: JCS', 'https://en.yna.co.kr/view/AEN1', '300')),
            'www.nhk.or.jp/*' => Http::response($this->rss('北朝鮮 党大会を開催', 'https://news.web.nhk/newsweb/na/na-k2')),
        ]);

        $this->artisan('nk-alert:scan')->assertSuccessful();

        $this->assertSame(0, LaunchEvent::count());
    }

    public function test_a_misfiring_pattern_cannot_flood_the_log(): void
    {
        config(['launch_alert.max_new_per_hour' => 0]);
        $this->fakeFeeds(['en.yna.co.kr/*' => Http::response($this->rss('N. Korea fires ballistic missile toward East Sea: JCS', 'https://en.yna.co.kr/view/AEN1'))]);

        $this->artisan('nk-alert:scan')->assertSuccessful();

        $this->assertSame(0, LaunchEvent::count());
    }

    public function test_a_quake_near_the_test_site_is_added_for_a_person_to_check(): void
    {
        $quake = ['type' => 'Feature', 'properties' => ['url' => 'https://earthquake.usgs.gov/earthquakes/eventpage/us1', 'time' => now()->subMinutes(5)->getTimestamp() * 1000], 'geometry' => ['coordinates' => [129.08, 41.28, 0]]];
        $far = ['type' => 'Feature', 'properties' => ['url' => 'https://earthquake.usgs.gov/earthquakes/eventpage/us2', 'time' => now()->subMinutes(5)->getTimestamp() * 1000], 'geometry' => ['coordinates' => [139.7, 35.6, 10]]];
        $this->fakeFeeds(['earthquake.usgs.gov/*' => Http::response(['features' => [$quake, $far]])]);

        $this->artisan('nk-alert:scan')->assertSuccessful();

        $launch = LaunchEvent::sole();
        $this->assertSame('nuclear-test', $launch->type);
        $this->assertSame(LaunchEvent::REPORTED, $launch->status);
    }

    public function test_the_owner_gets_a_phone_message_when_a_launch_is_found(): void
    {
        config(['launch_alert.ntfy.topic' => 'a-long-secret-topic']);
        $this->fakeFeeds([
            'en.yna.co.kr/*' => Http::response($this->rss('N. Korea fires ballistic missile toward East Sea: JCS', 'https://en.yna.co.kr/view/AEN1')),
            'ntfy.sh*' => Http::response('{}'),
        ]);

        $this->artisan('nk-alert:scan')->assertSuccessful();

        Http::assertSent(fn ($request) => $request->url() === 'https://ntfy.sh'
            && $request['topic'] === 'a-long-secret-topic'
            && $request['title'] === 'North Korean launch reported');
    }

    public function test_a_failing_phone_service_does_not_stop_the_scanner(): void
    {
        config(['launch_alert.ntfy.topic' => 'a-long-secret-topic']);
        $this->fakeFeeds([
            'en.yna.co.kr/*' => Http::response($this->rss('N. Korea fires ballistic missile toward East Sea: JCS', 'https://en.yna.co.kr/view/AEN1')),
            'ntfy.sh*' => Http::response('', 500),
        ]);

        $this->artisan('nk-alert:scan')->assertSuccessful();

        $this->assertSame(1, LaunchEvent::count());
    }

    public function test_a_feed_that_keeps_failing_is_reported_once_and_again_when_it_is_back(): void
    {
        config(['launch_alert.ntfy.topic' => 'a-long-secret-topic', 'launch_alert.feed_failure_alert_after' => 2]);
        $sent = [];
        $yonhapIsDown = true;

        // One fake for the whole test, so what it recorded is not lost between the runs.
        Http::fake(function ($request) use (&$sent, &$yonhapIsDown) {
            if ($request->url() === 'https://ntfy.sh') {
                $sent[] = $request['title'];

                return Http::response('{}');
            }

            if (str_contains($request->url(), 'en.yna.co.kr')) {
                return $yonhapIsDown
                    ? Http::response('', 500)
                    : Http::response($this->rss('Weather in Seoul', 'https://en.yna.co.kr/view/AEN9'));
            }

            return Http::response('', 404);
        });

        foreach ([1, 2, 3] as $minute) {
            $this->artisan('nk-alert:scan')->assertSuccessful();
        }

        $this->assertSame(1, count(array_filter($sent, fn ($title) => $title === 'Feed Yonhap is failing')));

        $yonhapIsDown = false;
        $this->artisan('nk-alert:scan')->assertSuccessful();

        $this->assertContains('Feed Yonhap is back', $sent);
    }

    public function test_near_misses_are_found_for_the_report(): void
    {
        $this->assertTrue(LaunchHeadline::nearMiss('N. Korea says it test-fired a new missile, KCNA reports'));
        $this->assertFalse(LaunchHeadline::nearMiss('N. Korea fires ballistic missile toward East Sea: JCS'));
        $this->assertFalse(LaunchHeadline::nearMiss('Seoul weather: rain on Monday'));
    }

    public function test_the_report_lists_what_the_rules_make_of_the_feeds(): void
    {
        $this->fakeFeeds([
            'en.yna.co.kr/*' => Http::response($this->rss('N. Korea fires ballistic missile toward East Sea: JCS', 'https://en.yna.co.kr/view/AEN1')),
        ]);

        $this->artisan('nk-alert:report')
            ->expectsOutputToContain('LAUNCH (ballistic)')
            ->expectsOutputToContain('1 headline(s) read: 1 taken for launches')
            ->assertSuccessful();

        $this->assertSame(0, LaunchEvent::count());
    }

    public function test_the_scanner_can_be_turned_off(): void
    {
        config(['launch_alert.scan' => false]);
        Http::fake();

        $this->artisan('nk-alert:scan')->assertSuccessful();

        Http::assertNothingSent();
    }
}
