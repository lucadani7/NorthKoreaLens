<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

/**
 * The address of the page the visitor is on in every language it exists in, for the canonical
 * link and the hreflang links in the head: how search engines learn that /ro/glossary and
 * /de/glossary are the same page in two languages.
 */
final class LocaleAlternates
{
    /** Pages worth indexing in every language. */
    private const ROUTES = [
        'home',
        'posts.show',
        'about',
        'editorial-policy',
        'how-to-help',
        'updates',
        'sources',
        'propaganda.statistics',
        'geography',
        'glossary',
        'calendar',
        'market-prices',
        'launches',
        'team',
        'editorial-reports.index',
    ];

    /** @return array{canonical: string, alternates: array<string, string>, default: string}|null */
    public static function forRequest(Request $request): ?array
    {
        $route = $request->route();

        if (! $route instanceof Route || ! in_array($route->getName(), self::ROUTES, true)) {
            return null;
        }

        $name = (string) $route->getName();
        $parameters = $route->parameters();
        $locales = LocalizedUrl::locales();
        $original = null;
        $post = $parameters['post'] ?? null;

        // A post exists in the language it was written in and in its translations only.
        if ($post instanceof Post) {
            $original = $post->language;
            $available = [$post->language, ...$post->translations()->pluck('locale')->all()];
            $locales = array_values(array_filter($locales, fn (string $code) => in_array($code, $available, true)));
        }

        if ($locales === []) {
            return null;
        }

        $url = fn (string $locale): string => route($name, [...$request->query->all(), ...$parameters, 'locale' => $locale]);

        $current = app()->getLocale();
        $default = (string) $request->attributes->get('default_locale', config('app.locale'));

        return [
            // The page of a post in a language it has no translation for is a copy of the original.
            'canonical' => $url(in_array($current, $locales, true) ? $current : ($original ?? $locales[0])),
            'alternates' => collect($locales)->mapWithKeys(fn (string $code) => [self::hreflang($code) => $url($code)])->all(),
            'default' => $url(in_array($default, $locales, true) ? $default : $locales[0]),
        ];
    }

    /** The code search engines expect for a language (Portuguese is the Brazilian one). */
    public static function hreflang(string $locale): string
    {
        /** @var array<string, string> $codes */
        $codes = config('locales.hreflang', []);

        return $codes[$locale] ?? $locale;
    }
}
