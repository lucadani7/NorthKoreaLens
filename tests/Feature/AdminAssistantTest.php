<?php

namespace Tests\Feature;

use App\Assistant\AssistantTools;
use App\Filament\Pages\Assistant;
use App\Models\LinkCheck;
use App\Models\Post;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.anthropic.key' => 'test-key']);
        $this->actingAs(User::factory()->admin()->create());
    }

    private function say(string $text): array
    {
        return ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => $text]]];
    }

    private function useTool(string $name, array $input = []): array
    {
        return [
            'stop_reason' => 'tool_use',
            'content' => [['type' => 'tool_use', 'id' => 'toolu_1', 'name' => $name, 'input' => $input]],
        ];
    }

    public function test_it_answers_a_question(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response($this->say('All quiet.'))]);

        Livewire::test(Assistant::class)
            ->set('question', 'How is the site?')
            ->call('ask')
            ->assertSet('question', '')
            ->assertSet('messages', [
                ['role' => 'user', 'content' => 'How is the site?'],
                ['role' => 'assistant', 'content' => 'All quiet.'],
            ]);

        Http::assertSent(fn (Request $request) => $request->hasHeader('x-api-key', 'test-key')
            && $request['messages'][0]['content'] === 'How is the site?');
    }

    public function test_it_reads_the_dead_links_for_the_model(): void
    {
        LinkCheck::create([
            'url_hash' => LinkCheck::hash('https://news.example/gone'),
            'url' => 'https://news.example/gone',
            'status' => 'dead',
            'failures' => 2,
            'used_in' => ['database/data/analysis/batch-1.json'],
            'checked_at' => now(),
        ]);

        Http::fake(['api.anthropic.com/*' => Http::sequence()
            ->push($this->useTool('link_problems'))
            ->push($this->say('One link is dead.'))]);

        Livewire::test(Assistant::class)
            ->set('question', 'Which links are dead?')
            ->call('ask')
            ->assertSet('messages.1.content', 'One link is dead.');

        Http::assertSentCount(2);
        Http::assertSent(function (Request $request) {
            $messages = $request['messages'];
            $last = end($messages);

            return $last['role'] === 'user'
                && is_array($last['content'])
                && str_contains($last['content'][0]['content'], 'https://news.example/gone')
                && $last['content'][0]['tool_use_id'] === 'toolu_1'
                // A tool call without arguments goes back as {} and not as [].
                && str_contains($request->body(), '"input":{}');
        });
    }

    public function test_without_a_key_it_sends_nothing(): void
    {
        config(['services.anthropic.key' => null]);
        Http::fake();

        Livewire::test(Assistant::class)
            ->assertSee('ANTHROPIC_API_KEY')
            ->set('question', 'Hello')
            ->call('ask')
            ->assertSet('messages', []);

        Http::assertNothingSent();
    }

    public function test_a_failing_api_gives_a_message_and_not_an_error_page(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response(['error' => 'overloaded'], 529)]);

        Livewire::test(Assistant::class)
            ->set('question', 'Hello')
            ->call('ask')
            ->assertSet('messages.1.role', 'assistant')
            ->assertSee('could not be reached');
    }

    public function test_regular_users_cannot_open_it(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(Assistant::getUrl())->assertForbidden();
    }

    public function test_the_tools_only_read(): void
    {
        $source = Source::factory()->create(['name' => 'Daily NK']);
        Post::factory()->create(['title' => 'Rice prices climb', 'source_id' => $source->id]);
        Post::factory()->unpublished()->create(['title' => 'Rice draft', 'source_id' => $source->id]);
        Post::factory()->create(['title' => 'A missile test', 'source_id' => $source->id]);

        $tools = new AssistantTools;

        $found = json_decode($tools->run('find_posts', ['query' => 'RICE']), true);
        $this->assertCount(2, $found['posts']);
        $this->assertSame('Daily NK', $found['posts'][0]['source']);

        $drafts = json_decode($tools->run('find_posts', ['query' => 'rice', 'drafts_only' => true]), true);
        $this->assertSame(['Rice draft'], array_column($drafts['posts'], 'title'));

        $overview = json_decode($tools->run('site_overview', []), true);
        $this->assertSame(2, $overview['published_posts']);
        $this->assertSame(1, $overview['drafts']);

        $this->assertSame(1, count(json_decode($tools->run('sources_status', []), true)['sources']));
        $this->assertStringContainsString('Unknown tool', $tools->run('delete_everything', []));
        $this->assertSame(3, Post::count());
    }
}
