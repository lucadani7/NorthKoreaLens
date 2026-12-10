<?php

namespace App\Support;

/**
 * The language in the address: /ro/glossary, /de/posts/12. Every public page has one address per
 * language, so that search engines can index each translation and readers can share the one
 * they are reading.
 */
final class LocalizedUrl
{
    /**
     * Public pages that used to live at /glossary and so on. They keep an address without the
     * language that sends the visitor to the same page in their language.
     */
    public const LEGACY_PATHS = [
        '/',
        'search',
        'posts/{post}',
        'about',
        'editorial-policy',
        'how-to-help',
        'updates',
        'sources',
        'propaganda/statistics',
        'propaganda/rodong-rewind',
        'propaganda/rodong-rewind/rss',
        'geography',
        'glossary',
        'calendar',
        'market-prices',
        'launches',
        'team',
    ];

    /** @return list<string> */
    public static function locales(): array
    {
        return array_map('strval', array_keys(config('locales.supported')));
    }

    /**
     * The same address in another language, as a relative address; null when the address has no
     * language in it, or belongs to another site.
     */
    public static function switch(string $url, string $locale, string $host): ?string
    {
        $parts = parse_url($url);

        if ($parts === false || (isset($parts['host']) && $parts['host'] !== $host)) {
            return null;
        }

        $segments = explode('/', ltrim($parts['path'] ?? '/', '/'), 2);

        if (! in_array($segments[0], self::locales(), true)) {
            return null;
        }

        $rest = ($segments[1] ?? '') !== '' ? '/'.$segments[1] : '';

        return '/'.$locale.$rest
            .(isset($parts['query']) ? '?'.$parts['query'] : '')
            .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }

    /** Links between our own pages, written as /glossary in Markdown, get the language of the reader. */
    public static function prefixLinks(string $html, string $locale): string
    {
        return (string) preg_replace(
            '~href="/(about|editorial-policy|how-to-help|updates|sources|propaganda/(?:statistics|rodong-rewind)|geography|glossary|calendar|market-prices|launches|team|search|posts)(?=[/?#"])~',
            'href="/'.$locale.'/$1',
            $html,
        );
    }
}
