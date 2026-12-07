<?php

namespace App\Http\Middleware;

use App\Data\CategoryData;
use App\Data\LaunchCounterData;
use App\Models\Category;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => app()->getLocale(),
            'locales' => $this->locales(),
            'languageChoice' => fn () => $this->languageChoice($request),
            // Interface strings of the current language (lang/{locale}.json), keyed by the English text.
            'translations' => fn () => app('translator')->getLoader()->load(app()->getLocale(), '*', '*'),
            // Feed sections for the phone menu, which is on every public page.
            'sections' => fn () => CategoryData::collect(Category::orderBy('sort_order')->get()),
            // "Days since the last confirmed ballistic missile", in the header of every public page.
            'launchCounter' => fn () => LaunchCounterData::current(),
            // The form for reporting a mistake, linked from the footer; null when none is set.
            'report' => filled(config('site.report_url')) ? [
                'url' => (string) config('site.report_url'),
                'pageField' => filled(config('site.report_page_field')) ? (string) config('site.report_page_field') : null,
            ] : null,
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * Whether the visitor still has to pick a language. New visitors are asked once, on a screen
     * that lists all the languages alike, instead of being dropped into the default (Romanian):
     * nobody forgets to switch, and nobody is pushed into a language they did not want.
     * The browser's language is only a suggestion, shown first; it is never applied on its own.
     *
     * @return array{chosen: bool, suggested: string|null, prompts: array<string, string>}
     */
    private function languageChoice(Request $request): array
    {
        /** @var array<string, string> $supported */
        $supported = config('locales.supported');
        $saved = $request->cookie(config('locales.cookie'));
        $fromAddress = $request->attributes->get('locale_from_address');
        $chosen = $request->user()?->preferredLocale() !== null
            || (is_string($saved) && array_key_exists($saved, $supported))
            // Someone who arrives at /de/... from a search or a shared link has already got the language they want.
            || (is_string($fromAddress) && $fromAddress !== $request->attributes->get('default_locale', config('app.locale')));

        if ($chosen) {
            return ['chosen' => true, 'suggested' => null, 'prompts' => []];
        }

        /** @var array<string, string> $prompts */
        $prompts = config('locales.prompts');

        return ['chosen' => false, 'suggested' => $this->browserLanguage($request), 'prompts' => $prompts];
    }

    /**
     * The first of the browser's languages, in its order of preference, that NK Lens speaks.
     * Only the main language counts ("pt-BR" is Portuguese); Norwegian browsers may send "no"
     * or "nn", which get the Bokmål interface. None, when the browser asks for none of ours.
     */
    private function browserLanguage(Request $request): ?string
    {
        /** @var array<string, string> $supported */
        $supported = config('locales.supported');

        foreach ($request->getLanguages() as $language) {
            $code = strtolower(strtok(str_replace('-', '_', $language), '_') ?: '');
            $code = in_array($code, ['no', 'nn'], true) ? 'nb' : $code;

            if (array_key_exists($code, $supported)) {
                return $code;
            }
        }

        return null;
    }

    /**
     * The interface languages for the language picker, in their own names.
     *
     * @return list<array{code: string, name: string}>
     */
    private function locales(): array
    {
        /** @var array<string, string> $supported */
        $supported = config('locales.supported');

        $locales = [];

        foreach ($supported as $code => $name) {
            $locales[] = ['code' => $code, 'name' => $name];
        }

        return $locales;
    }
}
