<?php

namespace App\Filament\Pages;

use App\Assistant\AdminAssistant;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Throwable;

/** A chat with an assistant that can look at the site (links, sources, posts) but not change it. */
class Assistant extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 7;

    protected string $view = 'filament.pages.assistant';

    /** @var list<array{role: string, content: string}> */
    public array $messages = [];

    public string $question = '';

    public function configured(): bool
    {
        return AdminAssistant::configured();
    }

    public function ask(AdminAssistant $assistant): void
    {
        $question = Str::limit(trim($this->question), 1000, '');

        if ($question === '' || ! AdminAssistant::configured()) {
            return;
        }

        $this->question = '';
        $this->messages[] = ['role' => 'user', 'content' => $question];

        try {
            $answer = $assistant->reply(array_slice($this->messages, -20));
        } catch (Throwable $e) {
            report($e);
            $answer = 'The assistant could not be reached. Check ANTHROPIC_API_KEY and try again.';
        }

        $this->messages[] = ['role' => 'assistant', 'content' => $answer];
    }

    public function clear(): void
    {
        $this->messages = [];
    }
}
