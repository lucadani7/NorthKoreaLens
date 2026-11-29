<?php

namespace App\Jobs;

use App\Models\Post;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

/**
 * Sends a state-media post to the Rodong Sinmun Unspun service and stores what it suggests as a
 * proposal. Nothing reaches the site until an editor applies it in the admin panel.
 */
class AnalyzeStateMediaPost implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * The Rodong Sinmun site is often down: wait five minutes, then half an hour.
     *
     * @var list<int>
     */
    public array $backoff = [300, 1800];

    public function __construct(public Post $post, public bool $force = false)
    {
        // Its own queue and worker: a Rodong Sinmun page can take minutes to load, and audio or
        // feed jobs must not wait behind it.
        $this->onQueue('unspun');
    }

    /** One analysis per post at a time, so the daily retry does not queue a post that is already waiting. */
    public int $uniqueFor = 7200;

    public function uniqueId(): string
    {
        return (string) $this->post->id;
    }

    public function handle(): void
    {
        $url = config('services.unspun.url');

        if (blank($url) || blank($this->post->original_url)) {
            return;
        }

        // An applied or rejected proposal is an editor's decision: keep it unless asked to redo it.
        // A post published without its text (the site did not load) is tried again, as readers were promised.
        if (! $this->force
            && $this->post->no_excerpt_reason !== 'text_not_found'
            && in_array($this->post->proposal_status, ['applied', 'rejected', 'unchanged'], true)) {
            return;
        }

        $token = config('services.unspun.token');

        $response = Http::timeout(config('services.unspun.timeout'))
            ->acceptJson()
            ->withHeaders(filled($token) ? ['X-Unspun-Token' => $token] : [])
            ->post(rtrim((string) $url, '/').'/api/unspin', ['url' => $this->post->original_url])
            ->throw();

        $techniques = array_values(array_filter(
            (array) $response->json('detectedTechniques', []),
            fn ($technique) => is_string($technique) && $technique !== '',
        ));

        $reason = $response->json('noExcerptReason');
        $reason = in_array($reason, ['text_not_found', 'propaganda_only'], true) ? $reason : null;

        // The Rodong Sinmun site often loads only part of a page: try again in half an hour
        // before giving up on the text.
        if ($reason === 'text_not_found' && $this->attempts() < $this->tries) {
            $this->release(1800);

            return;
        }

        $excerpt = self::text($response->json('excerpt'));
        $note = self::cleanNote(self::text($response->json('suggestedEditorialNote')));

        // An older version of the service sent a placeholder, or the headline, when it found no facts.
        if ($excerpt !== null && (str_contains($excerpt, 'no independent factual details extracted')
            || mb_strtolower($excerpt) === mb_strtolower(trim((string) $this->post->title)))) {
            $excerpt = null;
            $reason ??= 'propaganda_only';
        }

        // A proposal that would change nothing does not need a review.
        // A new reason for an empty excerpt is news too: readers would otherwise be told the old one.
        $unchanged = self::same($excerpt, $this->post->excerpt)
            && self::same($note, $this->post->editorial_note)
            && ($reason === null || filled($this->post->excerpt) || $reason === $this->post->no_excerpt_reason);

        // saveQuietly: a proposal is not searchable, so the search index stays as it is.
        $this->post->forceFill([
            'proposed_excerpt' => $excerpt,
            'proposed_editorial_note' => $note,
            'proposal_techniques' => $techniques,
            'proposal_status' => $unchanged ? 'unchanged' : 'pending',
            'proposal_reason' => $reason,
            'proposal_analyzed_at' => now(),
        ])->saveQuietly();
    }

    /** True when the proposed text is empty or the same as what the post already has. */
    private static function same(?string $proposed, ?string $current): bool
    {
        return $proposed === null || $proposed === self::text($current);
    }

    /**
     * Removes what an older version of the service put in the note: the heading readers already see
     * above the box, and the list of techniques meant for the editor.
     */
    private static function cleanNote(?string $note): ?string
    {
        if ($note === null) {
            return null;
        }

        $note = preg_replace('/^What the article doesn.t say:\s*/u', '', $note);
        $note = preg_replace('/\s*Propaganda techniques flagged for AI & editorial review:.*$/us', '', (string) $note);
        $note = str_replace('(Rodong Sinmun / KCNA)', '(Rodong Sinmun)', (string) $note);

        return self::text($note);
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
