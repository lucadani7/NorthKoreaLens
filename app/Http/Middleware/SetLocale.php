<?php

namespace App\Http\Middleware;

use App\Support\LocalizedUrl;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the interface language. Public pages have it in the address (/de/glossary), and then
 * the address decides. For everything else: the signed-in user's language first, then the
 * visitor's saved choice, then the app default (Romanian). The browser's language is ignored
 * on purpose: many readers keep their browser in English and would never notice that
 * NK Lens speaks other languages.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        // setLocale() overwrites config('app.locale') too, so the default is kept before it goes.
        $request->attributes->set('default_locale', (string) config('app.locale'));

        $locale = $this->fromAddress($request) ?? $this->resolve($request);

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        // Links to public pages are made in the language of the page the visitor is on.
        URL::defaults(['locale' => $locale]);

        return $next($request);
    }

    /**
     * The language in the address, when the page has one. It is taken out of the route
     * parameters, so that controllers do not receive it as an argument.
     */
    private function fromAddress(Request $request): ?string
    {
        $route = $request->route();

        if (! $route instanceof Route) {
            return null;
        }

        $locale = $route->parameter('locale');

        if (! is_string($locale) || ! in_array($locale, LocalizedUrl::locales(), true)) {
            return null;
        }

        $route->forgetParameter('locale');
        $request->attributes->set('locale_from_address', $locale);

        return $locale;
    }

    private function resolve(Request $request): string
    {
        /** @var list<string> $supported */
        $supported = array_keys(config('locales.supported'));
        $userLocale = $request->user()?->preferredLocale();

        if ($userLocale !== null) {
            return $userLocale;
        }

        $saved = $request->cookie(config('locales.cookie'));

        if (is_string($saved) && in_array($saved, $supported, true)) {
            return $saved;
        }

        return config('app.locale');
    }
}
