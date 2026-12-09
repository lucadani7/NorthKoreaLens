<?php

namespace App\Services;

use App\Models\Post;
use App\Models\RodongRevision;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class RodongRewind
{
    public function check(Post $post): ?bool
    {
        $lock = Cache::lock("rodong-rewind:post:{$post->id}", 120);
        if (! $lock->get()) {
            return null;
        }

        try {
            $url = (string) $post->original_url;

            $title = null;
            $paragraphs = [];

            try {
                [$title, $paragraphs] = $this->fetch($url);
                $error = null;
            } catch (ConnectionException) {
                $error = 'Could not connect to the article.';
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }

            $checkedAt = now();

            return DB::transaction(function () use ($post, $url, $error, $title, $paragraphs, $checkedAt): ?bool {
                $current = Post::forRodongRewind()->lockForUpdate()->find($post->id);
                if ($current === null || $current->original_url !== $url) {
                    return null;
                }

                $attributes = ['source_url' => $url, 'checked_at' => $checkedAt];

                if ($error !== null) {
                    $current->rodongRevisions()->create($attributes + [
                        'status' => RodongRevision::FAILED,
                        'error' => $error,
                    ]);

                    return false;
                }

                $previous = $current->rodongRevisions()->whereNotNull('title')->latest('id')->first();
                if ($previous?->source_url !== $url) {
                    $previous = null;
                }

                if ($previous !== null && $previous->title === $title && $previous->paragraphs === $paragraphs) {
                    // A retry can succeed in the same second as a failure without creating a revision.
                    $lastFailure = $current->rodongRevisions()->where('source_url', $url)
                        ->where('status', RodongRevision::FAILED)->max('id');
                    $previous->update([
                        'last_confirmed_at' => $checkedAt,
                        'last_confirmed_after_failure_id' => $lastFailure ?? 0,
                    ]);

                    return true;
                }

                $current->rodongRevisions()->create($attributes + [
                    'status' => $previous === null ? RodongRevision::BASELINE : RodongRevision::PENDING,
                    'last_confirmed_at' => $checkedAt,
                    'previous_id' => $previous?->getKey(),
                    'previous_checked_at' => $previous?->last_confirmed_at,
                    'title' => $title,
                    'paragraphs' => $paragraphs,
                    'differences' => $previous === null ? null : $this->differences($previous, $title, $paragraphs),
                ]);

                return true;
            });
        } finally {
            $lock->release();
        }
    }

    /** @return array{string, list<string>} */
    private function fetch(string $url): array
    {
        $parts = parse_url($url);

        if (! filter_var($url, FILTER_VALIDATE_URL) || ! is_array($parts)
            || ! in_array(strtolower($parts['host'] ?? ''), ['www.rodong.rep.kp', 'rodong.rep.kp'], true)
            || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            throw new RuntimeException('Invalid Rodong Sinmun article URL.');
        }

        $response = Http::accept('text/html')->connectTimeout(10)->timeout(45)->withoutRedirecting()->get($url);
        if (! $response->successful() || $response->status() === 206) {
            throw new RuntimeException('Unexpected HTTP status '.$response->status().'.');
        }

        $html = $response->body();
        $document = new DOMDocument;
        if (! mb_check_encoding($html, 'UTF-8')
            || ! $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            throw new RuntimeException('Invalid article HTML.');
        }

        $xpath = new DOMXPath($document);
        foreach ($xpath->query('//*[@id="articleContent"]//script | //*[@id="articleContent"]//style') ?: [] as $node) {
            if ($node instanceof DOMElement) {
                $node->parentNode?->removeChild($node);
            }
        }
        foreach ($xpath->query('//*[@id="articleContent"]//br') ?: [] as $node) {
            if ($node instanceof DOMElement) {
                $node->parentNode?->replaceChild($document->createTextNode(' '), $node);
            }
        }

        $title = $this->normalize($xpath->evaluate('string((//*[@id="articleContent"]//p[contains(concat(" ", normalize-space(@class), " "), " TitleP ")])[1])'));
        $paragraphs = [];
        foreach ($xpath->query('//*[@id="articleContent"]//p[contains(concat(" ", normalize-space(@class), " "), " TextP ")]') ?: [] as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $paragraph = $this->normalize($node->textContent);
            if ($paragraph !== '') {
                $paragraphs[] = $paragraph;
            }
        }

        if ($title === '' || $paragraphs === []) {
            throw new RuntimeException('Article title or paragraphs are missing.');
        }

        return [$title, $paragraphs];
    }

    private function normalize(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Keep the changed title and the paragraph range between the common start and end.
     *
     * @param  list<string>  $paragraphs
     * @return array{before: list<string>, after: list<string>}
     */
    private function differences(RodongRevision $previous, string $title, array $paragraphs): array
    {
        $before = $previous->paragraphs ?? [];
        $after = $paragraphs;
        $start = 0;
        $end = 0;
        $sharedLength = min(count($before), count($after));

        while ($start < $sharedLength && $before[$start] === $after[$start]) {
            $start++;
        }

        while ($end < $sharedLength - $start && $before[count($before) - $end - 1] === $after[count($after) - $end - 1]) {
            $end++;
        }

        return [
            'before' => [
                ...($previous->title !== $title ? [(string) $previous->title] : []),
                ...array_slice($before, $start, count($before) - $start - $end),
            ],
            'after' => [
                ...($previous->title !== $title ? [$title] : []),
                ...array_slice($after, $start, count($after) - $start - $end),
            ],
        ];
    }
}
