<?php

namespace App\Http\Controllers;

use App\Calendar\CalendarPresenter;
use App\Calendar\IntercoreanCalendar;
use App\Data\CategoryData;
use App\Data\PaginationData;
use App\Data\PostData;
use App\Data\TopicData;
use App\Enums\SourceType;
use App\Models\Category;
use App\Models\Post;
use App\Models\Source;
use App\Models\Topic;
use App\Services\MapPlaces;
use App\Support\VisitorRegion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class FeedController extends Controller
{
    public const PER_PAGE = 20;

    public function __invoke(Request $request): Response|RedirectResponse
    {
        $requestedCategory = $request->query('category');

        if (in_array($requestedCategory, Category::MERGED_SECTION_SLUGS, true)) {
            return redirect()->route('home', [
                ...$request->except('category'),
                'category' => Category::SOCIETY_CULTURE,
            ], 301);
        }

        // The home page is the News section, so /?category=news has one address: /.
        if ($requestedCategory === Category::DEFAULT) {
            return redirect()->route('home', $request->except('category'), 301);
        }

        $categories = Category::orderBy('sort_order')->get();

        $slug = $request->string('category')->toString() ?: Category::DEFAULT;
        $category = $categories->firstWhere('slug', $slug);

        if ($category === null) {
            abort(404);
        }

        // A topic filters inside the section (e.g. Society and culture → History).
        $topicSlug = $request->string('topic')->toString() ?: null;
        $topic = $topicSlug ? Topic::where('slug', $topicSlug)->first() : null;

        abort_if($topicSlug !== null && $topic === null, 404);

        // Inside Propaganda, one outlet (e.g. Rodong Sinmun) is a subsection of its own.
        $sourceSlug = $request->string('source')->toString() ?: null;

        abort_if($sourceSlug !== null && (
            ! $category->isPropaganda()
            || ! Source::where('slug', $sourceSlug)->where('type', SourceType::StateMedia)->exists()
        ), 404);

        $place = $request->query('place');
        $places = $place === null ? [] : MapPlaces::names();
        abort_unless($place === null || ($category->slug === Category::DEFAULT && is_string($place) && isset($places[$place])), 404);

        $locale = app()->getLocale();
        $now = now();
        $since = $request->query('since');
        $since = $category->slug === Category::DEFAULT
            && is_string($since)
            && preg_match('/^[1-9][0-9]{0,9}$/D', $since)
            && (int) $since <= $now->timestamp
                ? (int) $since
                : null;

        $feed = Post::feed()
            ->when($since !== null, fn ($query) => $query->where('published_at', '>', Carbon::createFromTimestamp($since, $now->timezone)))
            ->with(['source', 'category', 'topics', 'translations' => fn ($query) => $query->where('locale', $locale)])
            ->when($place, fn ($query, string $id) => $query->atMapPlace($id))
            ->when($topic, fn ($query) => $query->whereHas('topics', fn ($q) => $q->whereKey($topic?->id)))
            ->when($category->isPropaganda(), fn ($query) => $query->propaganda())
            ->when($sourceSlug, fn ($query, string $slug) => $query->whereHas('source', fn ($q) => $q->where('slug', $slug)))
            ->when(! $category->isPropaganda(), fn ($query) => $query->whereBelongsTo($category));

        $entries = clone $feed;

        if ($category->slug === Category::DEFAULT && $place === null) {
            // Rank after applying the feed filters. Only the newest matching article
            // takes a pagination slot for each event.
            $ranked = (clone $feed)->reorder()
                ->select('posts.id')
                ->selectRaw('ROW_NUMBER() OVER (
                    PARTITION BY news_event_id, CASE WHEN news_event_id IS NULL THEN id END
                    ORDER BY published_at DESC, id DESC
                ) AS event_position');

            $entries->whereIn('posts.id', DB::query()->fromSub($ranked, 'ranked_posts')
                ->select('id')->where('event_position', 1))
                ->with('newsEvent');
        }

        $posts = $entries->paginate(self::PER_PAGE)->withQueryString();

        $events = [];
        if ($category->slug === Category::DEFAULT && $place === null) {
            $eventIds = $posts->getCollection()->pluck('news_event_id')->filter();
            if ($eventIds->isNotEmpty()) {
                $members = $feed->whereIn('news_event_id', $eventIds)->get()->groupBy('news_event_id');

                foreach ($posts->getCollection() as $post) {
                    if ($post->newsEvent !== null && $members->has($post->news_event_id)) {
                        $events[] = [
                            'id' => $post->newsEvent->id,
                            'leadPostId' => $post->id,
                            'title' => $post->newsEvent->title,
                            'posts' => PostData::collect($members->get($post->news_event_id)),
                        ];
                    }
                }
            }
        }

        return Inertia::render('feed', [
            'posts' => PostData::collect($posts->getCollection()),
            'events' => $events,
            'pagination' => PaginationData::fromPaginator($posts),
            'categories' => CategoryData::collect($categories),
            'activeCategory' => $category->slug,
            // The topics that have published posts in this section, for the filter chips.
            'topics' => TopicData::collect(Topic::query()
                ->whereHas('posts', fn ($query) => $query->feed()->whereBelongsTo($category))
                ->orderBy('sort_order')
                ->get()),
            'activeTopic' => $topic?->slug,
            'activeSource' => $sourceSlug,
            'activePlace' => $place === null ? null : ['id' => $place, 'name' => __($places[$place])],
            'showRodongIntro' => $sourceSlug === Source::RODONG_SINMUN && $posts->currentPage() === 1,
            'showRodongSouthKoreaNote' => $sourceSlug === Source::RODONG_SINMUN
                && $posts->currentPage() === 1 && VisitorRegion::fromRequest($request)->isSouthKorea(),
            'activeSince' => $since,
            // Server time, so relative dates render the same on the server and in the browser.
            'now' => $now->toIso8601String(),
            // "Today in the Intercorean Calendar", on the first page of the home page only.
            'calendarToday' => $category->slug === Category::DEFAULT && $topic === null && $place === null && $posts->currentPage() === 1
                ? (new CalendarPresenter(IntercoreanCalendar::fromFile(), $locale))->today(now(IntercoreanCalendar::TIME_ZONE)->toDateString())
                : null,
        ]);
    }
}
