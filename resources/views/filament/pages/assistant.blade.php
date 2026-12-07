<x-filament-panels::page>
    @if (! $this->configured())
        <x-filament::section>
            Set <code>ANTHROPIC_API_KEY</code> in <code>.env</code> to turn the assistant on.
        </x-filament::section>
    @else
        <div class="space-y-3">
            @forelse ($messages as $message)
                <div @class([
                    'rounded-lg p-3 text-sm',
                    'bg-primary-50 dark:bg-primary-950 ml-12' => $message['role'] === 'user',
                    'bg-gray-50 dark:bg-white/5 mr-12' => $message['role'] !== 'user',
                ])>
                    @if ($message['role'] === 'user')
                        {{ $message['content'] }}
                    @else
                        <div class="fi-prose">
                            {!! Str::markdown($message['content'], ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Ask about the site: which links are dead, which sources have not been fetched, what is waiting for a decision, or find a post by its title. It only reads, it changes nothing.
                </p>
            @endforelse

            <div wire:loading wire:target="ask" class="text-sm text-gray-500 dark:text-gray-400">Looking…</div>
        </div>

        <form wire:submit="ask" class="flex items-start gap-2">
            <div class="grow">
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="question" maxlength="1000" placeholder="Ask something…" autofocus />
                </x-filament::input.wrapper>
            </div>
            <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="ask">Ask</x-filament::button>
            @if ($messages !== [])
                <x-filament::button type="button" color="gray" wire:click="clear">Clear</x-filament::button>
            @endif
        </form>
    @endif
</x-filament-panels::page>
