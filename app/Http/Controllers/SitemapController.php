<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use App\Support\LocaleAlternates;
use App\Support\LocalizedUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/**
 * The sitemap: an index, one file for the pages and one file for every thousand posts (a file may
 * hold 50,000 addresses, and every language of a post is an address of its own).
 */
class SitemapController extends Controller
{
    public const POSTS_PER_FILE = 1000;

    /** Pages that exist once, in every language. */
    private const PAGES = ['about', 'editorial-policy', 'how-to-help', 'updates', 'sources', 'propaganda.statistics', 'propaganda.rodong-rewind', 'geography', 'glossary', 'calendar', 'market-prices', 'launches', 'team', 'editorial-reports.index'];

    public function index(): Response
    {
        $files = [route('sitemap.pages')];
        $postFiles = (int) ceil(Post::feed()->count() / self::POSTS_PER_FILE);

        for ($page = 1; $page <= $postFiles; $page++) {
            $files[] = route('sitemap.posts', ['page' => $page]);
        }

        return $this->xml(view('sitemap.index', ['files' => $files]));
    }

    public function pages(): Response
    {
        $pages = [['route' => 'home', 'parameters' => []]];

        foreach (Category::orderBy('sort_order')->pluck('slug') as $slug) {
            // The home page is the News section.
            if ($slug !== Category::DEFAULT) {
                $pages[] = ['route' => 'home', 'parameters' => ['category' => $slug]];
            }
        }

        foreach (self::PAGES as $name) {
            $pages[] = ['route' => $name, 'parameters' => []];
        }

        $entries = [];

        foreach ($pages as $page) {
            array_push($entries, ...$this->entries($page['route'], $page['parameters'], LocalizedUrl::locales(), null));
        }

        return $this->xml(view('sitemap.urlset', ['entries' => $entries]));
    }

    public function posts(int $page): Response
    {
        $posts = Post::feed()
            ->with('translations:id,post_id,locale')
            ->reorder('id')
            ->forPage($page, self::POSTS_PER_FILE)
            ->get();

        abort_if($posts->isEmpty(), 404);

        $entries = [];

        foreach ($posts as $post) {
            $available = [$post->language, ...$post->translations->pluck('locale')->all()];
            $locales = array_values(array_filter(LocalizedUrl::locales(), fn (string $code) => in_array($code, $available, true)));

            array_push($entries, ...$this->entries('posts.show', ['post' => $post], $locales, $post->updated_at?->toAtomString()));
        }

        return $this->xml(view('sitemap.urlset', ['entries' => $entries]));
    }

    /**
     * One address per language, each listing all the others.
     *
     * @param  array<string, mixed>  $parameters
     * @param  list<string>  $locales
     * @return list<array{loc: string, lastmod: string|null, alternates: array<string, string>}>
     */
    private function entries(string $route, array $parameters, array $locales, ?string $lastmod): array
    {
        $urls = [];

        foreach ($locales as $locale) {
            $urls[$locale] = route($route, [...$parameters, 'locale' => $locale]);
        }

        $alternates = [];

        foreach ($urls as $locale => $url) {
            $alternates[LocaleAlternates::hreflang($locale)] = $url;
        }

        return array_values(array_map(fn (string $url) => [
            'loc' => $url,
            'lastmod' => $lastmod,
            'alternates' => $alternates,
        ], $urls));
    }

    private function xml(View $view): Response
    {
        return response($view->render(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
