<?php

namespace Tests\Feature;

use App\Events\NkAlertChanged;
use App\Models\LaunchEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class NkAlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->travelTo('2026-12-06 10:00:00');
    }

    private function launch(string $key, array $values = []): LaunchEvent
    {
        return LaunchEvent::create([
            'key' => $key,
            'launched_on' => '2026-12-06',
            'type' => 'ballistic',
            'status' => LaunchEvent::REPORTED,
            'sources' => [['name' => 'Yonhap', 'url' => 'https://en.yna.co.kr/view/AEN1', 'role' => 'media']],
            ...$values,
        ]);
    }

    public function test_nothing_to_show_without_a_recent_launch(): void
    {
        $this->launch('2026-01-04', ['launched_on' => '2026-01-04']);

        $this->getJson(route('nk-alert.latest'))->assertOk()->assertExactJson(['level' => null, 'status' => null, 'key' => null, 'type' => null, 'at' => null]);
    }

    public function test_a_launch_that_is_only_reported_is_a_notice(): void
    {
        $this->launch('auto-1');

        $this->getJson(route('nk-alert.latest'))->assertJson(['level' => 'notice', 'key' => 'auto-1', 'type' => 'ballistic']);
    }

    public function test_a_fresh_confirmed_ballistic_missile_is_an_alarm(): void
    {
        $this->launch('auto-1');
        $this->launch('auto-2', ['status' => LaunchEvent::CONFIRMED, 'confirmed_at' => now()->subMinutes(5)]);
        $this->launch('auto-3');

        $this->getJson(route('nk-alert.latest'))->assertJson(['level' => 'alarm', 'key' => 'auto-2']);
    }

    public function test_the_alarm_ends_after_half_an_hour(): void
    {
        $this->launch('auto-1', ['status' => LaunchEvent::CONFIRMED, 'confirmed_at' => now()->subMinutes(5)]);
        $this->travel(31)->minutes();
        Cache::flush();

        $this->getJson(route('nk-alert.latest'))->assertJson(['level' => 'notice']);
    }

    public function test_a_confirmed_cruise_missile_or_a_quake_is_only_a_notice(): void
    {
        $this->launch('auto-1', ['type' => 'cruise', 'status' => LaunchEvent::CONFIRMED, 'confirmed_at' => now()]);

        $this->getJson(route('nk-alert.latest'))->assertJson(['level' => 'notice', 'type' => 'cruise']);

        Cache::flush();
        LaunchEvent::query()->delete();
        $this->launch('auto-2', ['type' => 'nuclear-test']);

        $this->getJson(route('nk-alert.latest'))->assertJson(['level' => 'notice', 'type' => 'nuclear-test']);
    }

    public function test_a_retracted_launch_does_not_alert(): void
    {
        $this->launch('auto-1', ['status' => LaunchEvent::RETRACTED, 'retracted_at' => now()]);

        $this->getJson(route('nk-alert.latest'))->assertJson(['level' => null]);
    }

    public function test_the_open_pages_are_told_when_the_alert_changes(): void
    {
        Event::fake([NkAlertChanged::class]);

        $launch = $this->launch('auto-1');
        Event::assertDispatched(NkAlertChanged::class, fn ($event) => $event->alert['level'] === 'notice');

        $launch->confirm();
        Event::assertDispatched(NkAlertChanged::class, fn ($event) => $event->alert['level'] === 'alarm' && $event->alert['key'] === 'auto-1');

        // Saving without changing what the pages see sends nothing more.
        $launch->update(['notes' => 'Checked.']);
        Event::assertDispatchedTimes(NkAlertChanged::class, 2);

        $launch->retract();
        Event::assertDispatched(NkAlertChanged::class, fn ($event) => $event->alert['level'] === null);
    }

    public function test_a_failing_broadcast_does_not_stop_saving(): void
    {
        // Reverb without keys cannot even start a broadcaster, as on a server that is not set up yet.
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => null]);

        $this->assertSame('auto-1', $this->launch('auto-1')->key);
    }
}
