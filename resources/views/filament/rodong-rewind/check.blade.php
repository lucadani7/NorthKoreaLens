<div class="space-y-4">
    <p>{{ $revision->checked_at->format('Y-m-d H:i:s T') }} · {{ $revision->status }}</p>

    @if ($revision->error)
        <p>{{ $revision->error }}</p>
    @endif

    @if ($revision->explanation)
        <p class="whitespace-pre-wrap">{{ $revision->explanation }}</p>
    @endif

    @if ($revision->previous)
        <div class="space-y-2">
            <h3 class="font-semibold">Changed passages</h3>

            @foreach ($revision->differences['before'] ?? [] as $passage)
                <p><del>{{ $passage }}</del></p>
            @endforeach

            @foreach ($revision->differences['after'] ?? [] as $passage)
                <p><ins>{{ $passage }}</ins></p>
            @endforeach
        </div>

        <details class="space-y-2">
            <summary>Before · {{ $revision->previous_checked_at?->format('Y-m-d H:i:s T') }}</summary>
            <h3 class="font-semibold">{{ $revision->previous->title }}</h3>
            @foreach ($revision->previous->paragraphs as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
        </details>
    @endif

    @if ($revision->title)
        <details class="space-y-2">
            <summary>{{ $revision->previous ? 'After' : 'Baseline' }} · {{ $revision->checked_at->format('Y-m-d H:i:s T') }}</summary>
            <h3 class="font-semibold">{{ $revision->title }}</h3>
            @foreach ($revision->paragraphs as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
        </details>
    @endif
</div>
