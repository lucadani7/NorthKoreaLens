<?php

namespace Tests\Feature;

use App\Filament\Resources\LinkChecks\LinkCheckResource;
use App\Filament\Resources\LinkChecks\Pages\ListLinkChecks;
use App\Models\LinkCheck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LinkChecksAdminTest extends TestCase
{
    use RefreshDatabase;

    private function check(string $url, string $status, int $failures = 0): LinkCheck
    {
        return LinkCheck::create([
            'url_hash' => LinkCheck::hash($url),
            'url' => $url,
            'status' => $status,
            'failures' => $failures,
            'used_in' => ['database/data/analysis/batch-1.json'],
            'checked_at' => now(),
        ]);
    }

    public function test_admins_see_the_dead_and_unreachable_links_first(): void
    {
        $dead = $this->check('https://news.example/gone', 'dead', 2);
        $down = $this->check('https://down.example/page', 'unreachable', 1);
        $ok = $this->check('https://fine.example/page', 'ok');
        $blocked = $this->check('https://closed.example/page', 'blocked');

        $this->actingAs(User::factory()->admin()->create());

        $this->get(LinkCheckResource::getUrl('index'))->assertOk()->assertSee('https://news.example/gone');

        Livewire::test(ListLinkChecks::class)
            ->assertCanSeeTableRecords([$dead, $down])
            ->assertCanNotSeeTableRecords([$ok, $blocked])
            ->filterTable('status', ['blocked'])
            ->assertCanSeeTableRecords([$blocked])
            ->assertCanNotSeeTableRecords([$dead]);
    }

    public function test_a_link_can_be_forgotten(): void
    {
        $dead = $this->check('https://news.example/gone', 'dead', 2);

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ListLinkChecks::class)->callTableAction('delete', $dead);

        $this->assertModelMissing($dead);
    }

    public function test_the_menu_counts_the_links_with_a_problem(): void
    {
        $this->check('https://news.example/gone', 'dead', 2);
        $this->check('https://down.example/page', 'unreachable', 1);
        $this->check('https://fine.example/page', 'ok');

        $this->assertSame('2', LinkCheckResource::getNavigationBadge());
    }

    public function test_regular_users_cannot_see_it(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(LinkCheckResource::getUrl('index'))
            ->assertForbidden();
    }
}
