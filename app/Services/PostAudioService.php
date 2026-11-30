<?php

namespace App\Services;

use App\Contracts\SpeechSynthesizer;
use App\Models\Post;
use App\Models\PostTranslation;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class PostAudioService
{
    private const MAX_REQUEST_BYTES = 4500;

    public function __construct(private readonly SpeechSynthesizer $synthesizer) {}

    public function generate(int $postId, string $locale): void
    {
        $post = Post::withTrashed()->with('translations')->find($postId);

        if ($post === null) {
            return;
        }

        if ($post->trashed() || ! $post->isOriginalByNkLens()) {
            $this->clearPostAudio($post);

            return;
        }

        if (! $post->isPublished()) {
            return;
        }

        $record = $this->recordFor($post, $locale);

        if ($record === null) {
            return;
        }

        $payload = $this->payloadFor($post, $locale, true);

        if ($payload === null) {
            $this->clearRecordAudio($record);

            return;
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($this->diskName());

        if (
            $record->audio_hash === $payload['hash']
            && filled($record->audio_path)
            && $disk->exists($record->audio_path)
        ) {
            return;
        }

        $segments = [];

        foreach ($payload['parts'] as $part) {
            // The recited epigraph is a few lines: sent whole, so the voice keeps the verse together.
            $chunks = isset($part['prompt']) ? [$part['text']] : $this->splitText($part['text']);

            foreach ($chunks as $chunk) {
                $audio = isset($part['prompt'], $part['model'])
                    ? $this->synthesizer->synthesize($chunk, $part['language_code'], $part['voice_name'], $part['model'], $part['prompt'])
                    : $this->synthesizer->synthesize($chunk, $part['language_code'], $part['voice_name']);
                $audio = $this->stripMp3Metadata($audio);

                if ($audio === '') {
                    throw new RuntimeException("Text-to-speech returned empty audio for post {$postId} ({$locale}).");
                }

                $segments[] = $audio;
            }
        }

        $audio = implode('', $segments);
        $path = sprintf('post-audio/%d/%s/%s.mp3', $post->getKey(), $locale, $payload['hash']);

        if (! $disk->put($path, $audio)) {
            throw new RuntimeException("Unable to store generated audio for post {$postId} ({$locale}).");
        }

        $oldPath = $record->audio_path;

        try {
            $saved = $record->forceFill([
                'audio_path' => $path,
                'audio_hash' => $payload['hash'],
                'audio_generated_at' => now(),
            ])->saveQuietly();

            if (! $saved) {
                throw new RuntimeException("Unable to save generated audio metadata for post {$postId} ({$locale}).");
            }
        } catch (Throwable $exception) {
            $this->deletePath($path);

            throw $exception;
        }

        if ($oldPath !== null && $oldPath !== $path) {
            $this->deletePath($oldPath);
        }
    }

    public function audioUrlFor(Post $post, string $locale): ?string
    {
        if (! $post->isOriginalByNkLens() || ! $post->isPublished()) {
            return null;
        }

        $payload = $this->payloadFor($post, $locale, false);

        if ($payload === null) {
            return null;
        }

        $record = $payload['record'];
        $path = $record->audio_path;

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($this->diskName());

        if (
            $record->audio_hash !== $payload['hash']
            || ! is_string($path)
            || ! $disk->exists($path)
        ) {
            return null;
        }

        return $disk->url($path);
    }

    public function clearPostAudio(Post $post): void
    {
        $this->clearRecordAudio($post);

        foreach ($post->translations()->get() as $translation) {
            $this->clearRecordAudio($translation);
        }
    }

    public function clearPostBaseAudio(Post $post): void
    {
        $this->clearRecordAudio($post);
    }

    public function clearTranslationAudio(PostTranslation $translation): void
    {
        $this->clearRecordAudio($translation);
    }

    /**
     * @return list<string>
     */
    public function splitText(string $text): array
    {
        $sentences = preg_split('/(?<=[.!?…。！？])\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);

        if (! is_array($sentences)) {
            $sentences = [trim($text)];
        }

        $chunks = [];
        $current = '';

        foreach ($sentences as $sentence) {
            $sentenceChunks = strlen($sentence) <= self::MAX_REQUEST_BYTES
                ? [$sentence]
                : $this->splitLongSentence($sentence);

            foreach ($sentenceChunks as $sentenceChunk) {
                $candidate = $current === '' ? $sentenceChunk : $current.' '.$sentenceChunk;

                if (strlen($candidate) > self::MAX_REQUEST_BYTES && $current !== '') {
                    $chunks[] = $current;
                    $current = $sentenceChunk;
                } else {
                    $current = $candidate;
                }
            }
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    /**
     * @return array{
     *     record: Post|PostTranslation,
     *     parts: list<array{text: string, language_code: string, voice_name: string, model?: string, prompt?: string}>,
     *     hash: string
     * }|null
     */
    private function payloadFor(Post $post, string $locale, bool $strict): ?array
    {
        $record = $this->recordFor($post, $locale);

        if ($record === null || ! filled($record->title) || ! filled($record->body)) {
            return null;
        }

        $supported = config('locales.supported', []);
        $voices = config('services.google_tts.voices', []);
        $voice = $voices[$locale] ?? null;

        if (
            ! is_array($supported)
            || ! array_key_exists($locale, $supported)
            || ! is_array($voice)
            || ! is_string($voice['language_code'] ?? null)
            || ! is_string($voice['name'] ?? null)
        ) {
            if ($strict) {
                throw new InvalidArgumentException("No fixed Google Cloud TTS voice is configured for locale [{$locale}].");
            }

            return null;
        }

        // A post that quotes vulgar language warns listeners first, as the page warns readers.
        $warning = $post->strong_language
            ? __('Warning: this article contains a quote with vulgar language.', [], $locale).' '
            : '';
        $body = $this->speakableBody((string) $record->body);
        $text = $this->plainText($warning.$record->title."\n".$body);

        if ($text === '') {
            return null;
        }

        $hash = hash('sha256', $locale."\0".$voice['language_code']."\0".$voice['name']."\0".$text);
        $readerVoice = ['language_code' => $voice['language_code'], 'voice_name' => $voice['name']];
        $epigraph = $this->epigraphPart($post);
        $titleVoice = $this->titleVoice($post, $locale);

        if ($epigraph === null && $titleVoice === null) {
            return ['record' => $record, 'parts' => [['text' => $text, ...$readerVoice]], 'hash' => $hash];
        }

        // Title, then the epigraph in its own language, then the text, as on the page. A title kept
        // the same in every language (e.g. a French one) is read with a voice for its own language.
        $parts = $titleVoice === null
            ? [['text' => $this->plainText($warning.$record->title), ...$readerVoice]]
            : [['text' => $this->plainText($warning), ...$readerVoice], ['text' => $this->plainText((string) $record->title), ...$titleVoice]];

        if ($epigraph !== null) {
            $parts[] = $epigraph;
        }

        $parts[] = ['text' => $this->plainText($body), ...$readerVoice];
        $extra = $epigraph === null ? [] : [$epigraph['language_code'], $epigraph['voice_name'], $epigraph['model'], $epigraph['prompt'], $epigraph['text']];

        if ($titleVoice !== null) {
            $extra = [...$extra, 'title', $titleVoice['language_code'], $titleVoice['voice_name']];
        }

        return [
            'record' => $record,
            'parts' => array_values(array_filter($parts, fn (array $part) => $part['text'] !== '')),
            'hash' => hash('sha256', implode("\0", [$hash, ...$extra])),
        ];
    }

    /**
     * The voice for a title kept the same in every language, when it differs from the reader's.
     *
     * @return array{language_code: string, voice_name: string}|null
     */
    private function titleVoice(Post $post, string $locale): ?array
    {
        $language = (string) $post->title_language;
        $voice = config('services.google_tts.voices.'.$language);

        if ($language === '' || $language === $locale || ! is_array($voice)
            || ! is_string($voice['language_code'] ?? null) || ! is_string($voice['name'] ?? null)) {
            return null;
        }

        return ['language_code' => $voice['language_code'], 'voice_name' => $voice['name']];
    }

    /**
     * The epigraph, recited by Gemini-TTS in the language it is written in: told in words to perform
     * it like a verse, with rhythm and intonation, which the ordinary voices cannot do.
     * It is left out when its language is unknown: a voice for another language would mangle it.
     *
     * @return array{text: string, language_code: string, voice_name: string, model: string, prompt: string}|null
     */
    private function epigraphPart(Post $post): ?array
    {
        $locale = (string) $post->epigraph_language;
        $voice = config('services.google_tts.voices.'.$locale);
        $model = config('services.google_tts.recitation.model');
        $reciter = config('services.google_tts.recitation.voice');
        $language = config('locales.names_in_english.'.$locale);

        if (! filled($post->epigraph) || ! is_array($voice) || ! is_string($voice['language_code'] ?? null)
            || ! is_string($model) || $model === '' || ! is_string($reciter) || $reciter === '') {
            return null;
        }

        $lines = preg_split('/\R/u', (string) $post->epigraph) ?: [];

        // A Korean verse may come with its romanisation for readers; the Korean voice reads only the Hangul.
        if ($locale === 'ko') {
            $lines = array_filter($lines, fn (string $line) => preg_match('/\p{Hangul}/u', $line) === 1);
        }

        // Keep the line breaks: they tell the voice where each line of the verse ends.
        $text = trim(implode("\n", array_map(fn (string $line) => $this->plainText($line), $lines)));

        if ($text === '') {
            return null;
        }

        $prompt = 'Recite this short verse'.(is_string($language) ? " in {$language}, as a native speaker" : '')
            .'. Perform it like a well-known song or poem read aloud on stage: warm, expressive and'
            .' slightly playful, with a clear rhythm, natural intonation, a short pause at the end of'
            .' each line and a longer pause between stanzas. Do not sing and do not add any words.';

        return [
            'text' => $text,
            'language_code' => $voice['language_code'],
            'voice_name' => $reciter,
            'model' => $model,
            'prompt' => $prompt,
        ];
    }

    private function recordFor(Post $post, string $locale): Post|PostTranslation|null
    {
        return $locale === $post->language
            ? $post
            : $post->translationFor($locale);
    }

    /**
     * The body as it should be read aloud. A table (a paragraph whose lines start with "|") is read
     * row by row, each value after its column heading, instead of reading out the pipes.
     */
    private function speakableBody(string $body): string
    {
        $paragraphs = preg_split('/\n{2,}/', $body) ?: [];

        return implode("\n\n", array_map(function (string $paragraph): string {
            $lines = array_values(array_filter(array_map('trim', explode("\n", trim($paragraph))), fn (string $line) => $line !== ''));

            if ($lines === [] || array_filter($lines, fn (string $line) => ! str_starts_with($line, '|')) !== []) {
                return $paragraph;
            }

            $rows = array_map(
                fn (string $line) => array_map('trim', explode('|', (string) preg_replace('/^\||\|$/', '', $line))),
                array_values(array_filter($lines, fn (string $line) => preg_match('/^\|[\s:|-]+\|?$/', $line) !== 1)),
            );
            $headings = array_shift($rows) ?? [];
            $sentences = [];

            foreach ($rows as $cells) {
                $label = $cells[0];
                $values = [];

                foreach (array_slice($cells, 1, null, true) as $index => $cell) {
                    $heading = $headings[$index] ?? '';
                    $values[] = $heading !== '' ? "{$heading}: {$cell}" : $cell;
                }

                $sentences[] = rtrim(implode('. ', array_filter([$label, ...$values], fn (string $part) => $part !== '')), '.').'.';
            }

            return implode("\n", $sentences);
        }, $paragraphs));
    }

    private function plainText(string $content): string
    {
        $content = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#isu', ' ', $content) ?? $content;
        $content = preg_replace('/<\s*br\b[^>]*>|<\/(?:p|div|li|h[1-6]|section|article)\s*>/i', ' ', $content) ?? $content;
        $content = html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $content = preg_replace('/[\p{Z}\s]+/u', ' ', $content) ?? $content;

        return trim($content);
    }

    /**
     * @return list<string>
     */
    private function splitLongSentence(string $sentence): array
    {
        $words = preg_split('/\s+/u', trim($sentence), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $chunks = [];
        $current = '';

        foreach ($words as $word) {
            if (strlen($word) > self::MAX_REQUEST_BYTES) {
                if ($current !== '') {
                    $chunks[] = $current;
                    $current = '';
                }

                $characters = preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY) ?: str_split($word);

                foreach ($characters as $character) {
                    if ($current !== '' && strlen($current.$character) > self::MAX_REQUEST_BYTES) {
                        $chunks[] = $current;
                        $current = '';
                    }

                    $current .= $character;
                }

                continue;
            }

            $candidate = $current === '' ? $word : $current.' '.$word;

            if (strlen($candidate) > self::MAX_REQUEST_BYTES && $current !== '') {
                $chunks[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    private function stripMp3Metadata(string $audio): string
    {
        if (strlen($audio) >= 10 && substr($audio, 0, 3) === 'ID3') {
            $size = ((ord($audio[6]) & 0x7F) << 21)
                | ((ord($audio[7]) & 0x7F) << 14)
                | ((ord($audio[8]) & 0x7F) << 7)
                | (ord($audio[9]) & 0x7F);
            $offset = 10 + $size + ((ord($audio[5]) & 0x10) !== 0 ? 10 : 0);
            $audio = substr($audio, min($offset, strlen($audio)));
        }

        if (strlen($audio) >= 128 && substr($audio, -128, 3) === 'TAG') {
            $audio = substr($audio, 0, -128);
        }

        return $audio;
    }

    private function clearRecordAudio(Post|PostTranslation $record): void
    {
        $record->refresh();
        $path = $record->audio_path;

        if ($path !== null) {
            $this->deletePath($path);
        }

        if ($record->audio_path !== null || $record->audio_hash !== null || $record->audio_generated_at !== null) {
            $saved = $record->forceFill([
                'audio_path' => null,
                'audio_hash' => null,
                'audio_generated_at' => null,
            ])->saveQuietly();

            if (! $saved) {
                throw new RuntimeException('Unable to clear generated audio metadata.');
            }
        }
    }

    private function deletePath(string $path): void
    {
        $disk = Storage::disk($this->diskName());

        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException("Unable to delete generated audio at [{$path}].");
        }
    }

    private function diskName(): string
    {
        $disk = config('services.google_tts.disk');

        if (! is_string($disk) || $disk === '') {
            throw new InvalidArgumentException('Google Cloud TTS storage disk is not configured.');
        }

        return $disk;
    }
}
