<?php

namespace App\Http\Controllers;

use App\Data\GlossaryTermData;
use App\Data\PostData;
use App\Glossary\Glossary;
use App\Models\Category;
use App\Models\Post;
use App\Models\PostPlace;
use App\Models\RodongRevision;
use App\Models\Source;
use App\Services\MapPlaces;
use App\Services\PostAudioService;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    public function show(Post $post, PostAudioService $audio): Response
    {
        // Drafts and scheduled posts are not public yet. Deleted posts never reach here.
        abort_unless($post->isPublished(), 404);

        $locale = app()->getLocale();
        $post->load(['source', 'category', 'topics', 'translations' => fn ($query) => $query->where('locale', $locale)]);
        $translation = $post->translationFor($locale);
        $audioLocale = filled($translation?->body) ? $locale : $post->language;

        // "More on this topic": up to three other published posts that share a topic.
        $related = $post->topics->isEmpty() ? collect() : Post::feed()
            ->whereKeyNot($post->id)
            ->whereHas('topics', fn ($query) => $query->whereKey($post->topics->modelKeys()))
            ->with(['source', 'category', 'topics', 'translations' => fn ($query) => $query->where('locale', $locale)])
            ->limit(3)
            ->get();

        // Glossary terms named in the text: the page links their first mention to the glossary.
        $body = (string) $post->localized('body', $locale);
        $glossary = $post->isOriginalByNkLens() && $body !== ''
            ? array_map(fn (array $term) => GlossaryTermData::fromTerm($term, $audioLocale), Glossary::termsIn($body, $audioLocale))
            : [];

        $revisionHistory = $post->source?->slug === Source::RODONG_SINMUN
            ? $post->rodongRevisions()->publiclyVisible()
                ->latest('id')
                ->get()
                ->map(fn (RodongRevision $revision) => [
                    'id' => $revision->getKey(),
                    'anchor' => $revision->comparisonAnchor(),
                    'before' => $revision->differences['before'] ?? [],
                    'after' => $revision->differences['after'] ?? [],
                    'from' => $revision->previous_checked_at?->toIso8601String(),
                    'to' => $revision->checked_at->toIso8601String(),
                    'explanation' => $revision->explanation,
                    'changeTypeLabel' => $revision->change_type?->getLabel(),
                ])->all()
            : [];

        $mapPlaces = [];
        if ($post->category->slug === Category::DEFAULT) {
            $names = MapPlaces::names();
            $mapPlaces = $post->mapPlaces()->where('status', PostPlace::CONFIRMED)
                ->whereIn('place', array_keys($names))->orderBy('id')->pluck('place')
                ->map(fn (string $id) => ['id' => $id, 'name' => __($names[$id])])->all();
        }

        return Inertia::render('post', [
            'post' => PostData::fromModel($post, includeOriginalEditorialNote: true),
            // Full text only exists for content written by the NK Lens team.
            'body' => $post->localized('body', $locale),
            'audioUrl' => $post->isOriginalByNkLens() ? $audio->audioUrlFor($post, $audioLocale) : null,
            'glossary' => $glossary,
            'revisionHistory' => $revisionHistory,
            'mapPlaces' => $mapPlaces,
            'related' => PostData::collect($related),
            // Highlighted in the sections column and the phone menu.
            'activeCategory' => $post->category->slug,
            'now' => now()->toIso8601String(),
        ]);
    }
}
