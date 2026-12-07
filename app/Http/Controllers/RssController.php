<?php

namespace App\Http\Controllers;

use App\Enums\SourceType;
use App\Models\Category;
use App\Models\Post;
use App\Models\Source;
use App\Models\Topic;
use App\Support\LocaleAlternates;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * An RSS feed of the newest posts, whole or for one section (?category=analysis), with the same
 * filters as the pages (?topic=, ?source=). A reader app shows a post without the labels the
 * site puts around it, so a propaganda post carries the team's note instead of its excerpt,
 * and nothing links to the original.
 */
class RssController extends Controller
{
    public const ITEMS = 30;

    public function __invoke(Request $request): Response
    {
        $locale = app()->getLocale();

        $categorySlug = $request->string('category')->toString() ?: null;
        $category = $categorySlug !== null ? Category::where('slug', $categorySlug)->first() : null;

        abort_if($categorySlug !== null && $category === null, 404);

        $topicSlug = $request->string('topic')->toString() ?: null;
        $topic = $topicSlug !== null ? Topic::where('slug', $topicSlug)->first() : null;

        abort_if($topicSlug !== null && $topic === null, 404);

        $sourceSlug = $request->string('source')->toString() ?: null;

        abort_if($sourceSlug !== null && (
            $category === null
            || ! $category->isPropaganda()
            || ! Source::where('slug', $sourceSlug)->where('type', SourceType::StateMedia)->exists()
        ), 404);

        $posts = Post::feed()
            ->with(['category', 'translations' => fn ($query) => $query->where('locale', $locale)])
            ->when($category?->isPropaganda(), fn ($query) => $query->propaganda())
            ->when($category !== null && ! $category->isPropaganda(), fn ($query) => $query->whereBelongsTo($category))
            ->when($topic, fn ($query) => $query->whereHas('topics', fn ($q) => $q->whereKey($topic?->id)))
            ->when($sourceSlug, fn ($query, string $slug) => $query->whereHas('source', fn ($q) => $q->where('slug', $slug)))
            ->limit(self::ITEMS)
            ->get();

        $items = $posts->map(fn (Post $post) => [
            'title' => (string) $post->localized('title', $locale),
            'link' => route('posts.show', ['post' => $post, 'locale' => $locale]),
            'date' => $post->published_at?->toRfc2822String(),
            'section' => $post->category->name(),
            'description' => $this->description($post, $locale),
        ])->all();

        $query = array_filter(['category' => $categorySlug, 'topic' => $topicSlug, 'source' => $sourceSlug]);

        return response(view('rss', [
            'title' => config('app.name').($category !== null ? ' — '.$category->name() : ''),
            'description' => $category?->name() ?? (string) config('app.name'),
            'language' => LocaleAlternates::hreflang($locale),
            'link' => route('home', ['locale' => $locale, ...$query]),
            'self' => route('rss', ['locale' => $locale, ...$query]),
            'updated' => $posts->first()?->published_at?->toRfc2822String(),
            'items' => $items,
        ])->render(), 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }

    private function description(Post $post, string $locale): ?string
    {
        if ($post->strong_language) {
            return null;
        }

        $text = $post->isPropaganda()
            ? $post->localized('editorial_note', $locale)
            : $post->localized('excerpt', $locale);

        return filled($text) ? trim(strip_tags((string) $text)) : null;
    }
}
