<?php

namespace App\Data;

use App\Support\KeepHyphenated;
use App\Support\LocalizedUrl;
use Illuminate\Support\Str;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Extension\Table\TableExtension;
use Spatie\LaravelData\Data;

/**
 * A page written by the team in Markdown: resources/content/pages/{slug}/{locale}.md.
 * The first line is the title ("# About NK Lens"); the rest is the body.
 */
class PageData extends Data
{
    public function __construct(
        public string $slug,
        public string $title,
        /** The first paragraph as plain text, for the meta description. */
        public ?string $description,
        /** The body rendered to HTML. Raw HTML in the Markdown is stripped. */
        public string $html,
        /** The language the page is written in: the visitor's, or English when there is no translation yet. */
        public string $locale,
    ) {}

    /**
     * How our own Markdown is rendered: raw HTML is stripped, and links to other sites open in
     * a new tab while links between our pages stay in the same one.
     *
     * @return array<string, mixed>
     */
    public static function markdownOptions(): array
    {
        return [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'external_link' => [
                'internal_hosts' => [(string) parse_url((string) config('app.url'), PHP_URL_HOST)],
                'open_in_new_window' => true,
                'noopener' => 'external',
                'noreferrer' => 'external',
            ],
        ];
    }

    /** The page in the given language, falling back to English; null when the page does not exist. */
    public static function load(string $slug, string $locale): ?self
    {
        if (preg_match('/\A[a-z0-9-]+\z/', $slug.$locale) !== 1) {
            return null;
        }

        foreach (array_unique([$locale, 'en']) as $candidate) {
            $path = resource_path("content/pages/{$slug}/{$candidate}.md");

            if (is_file($path)) {
                return self::parse($slug, (string) file_get_contents($path), $candidate, $locale);
            }
        }

        return null;
    }

    private static function parse(string $slug, string $markdown, string $locale, string $readerLocale): self
    {
        $title = '';

        if (preg_match('/\A#\s+(.+)\R/u', $markdown, $match) === 1) {
            $title = trim($match[1]);
            $markdown = substr($markdown, strlen($match[0]));
        }

        $html = Str::markdown($markdown, self::markdownOptions(), [new ExternalLinkExtension, new TableExtension]);

        $description = null;

        if (preg_match('/<p>(.*?)<\/p>/su', $html, $match) === 1) {
            $description = Str::limit(trim(strip_tags($match[1])), 160);
        }

        return new self(
            slug: $slug,
            title: $title,
            description: $description,
            html: KeepHyphenated::html(LocalizedUrl::prefixLinks($html, $readerLocale)),
            locale: $locale,
        );
    }
}
