<?php

namespace App\Http\Controllers;

use App\Data\PaginationData;
use App\Enums\RodongChangeType;
use App\Models\Post;
use App\Models\RodongRevision;
use App\Support\LocaleAlternates;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response as RssResponse;
use Inertia\Inertia;
use Inertia\Response;

class RodongRewindController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $locale = app()->getLocale();
        $requestedType = $request->query('type');
        $type = is_string($requestedType) ? RodongChangeType::tryFrom($requestedType) : null;

        $revisions = $this->publicRevisions($locale)
            ->when($type, fn ($query, RodongChangeType $selected) => $query->where('change_type', $selected->value))
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('rodong-rewind', [
            'activeCategory' => 'rodong-rewind',
            'activeType' => $type?->value,
            'changeTypes' => array_map(fn (RodongChangeType $changeType) => [
                'value' => $changeType->value,
                'label' => $changeType->getLabel(),
            ], RodongChangeType::cases()),
            'revisions' => $revisions->getCollection()
                ->map(function (RodongRevision $revision) use ($locale): ?array {
                    $post = $revision->post;
                    if ($post === null) {
                        return null;
                    }

                    return [
                        'id' => $revision->getKey(),
                        'title' => $post->localized('title', $locale),
                        'from' => $revision->previous_checked_at?->toIso8601String(),
                        'to' => $revision->checked_at->toIso8601String(),
                        'explanation' => $revision->explanation,
                        'changeTypeLabel' => $revision->change_type?->getLabel(),
                        'comparisonUrl' => $this->comparisonUrl($revision, $post, $locale, absolute: false),
                    ];
                })->filter()->values()->all(),
            'pagination' => PaginationData::fromPaginator($revisions),
        ]);
    }

    public function rss(): RssResponse
    {
        $locale = app()->getLocale();
        $revisions = $this->publicRevisions($locale)->get();
        $items = $revisions->map(function (RodongRevision $revision) use ($locale): ?array {
            $post = $revision->post;
            if ($post === null) {
                return null;
            }

            return [
                'title' => $post->localized('title', $locale),
                'link' => $this->comparisonUrl($revision, $post, $locale),
                'guid' => 'urn:nklens:rodong-revision:'.$revision->getKey(),
                'date' => $revision->approved_at?->toRfc2822String(),
                'section' => $revision->change_type?->getLabel(),
                'description' => $revision->explanation,
            ];
        })->filter()->all();

        return response()->view('rss', [
            'title' => config('app.name').' — RodongRewind',
            'description' => 'RodongRewind',
            'language' => LocaleAlternates::hreflang($locale),
            'link' => route('propaganda.rodong-rewind', ['locale' => $locale]),
            'self' => route('propaganda.rodong-rewind-rss', ['locale' => $locale]),
            'updated' => $revisions->first()?->approved_at?->toRfc2822String(),
            'items' => $items,
        ], 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }

    /** @return Builder<RodongRevision> */
    private function publicRevisions(string $locale): Builder
    {
        return RodongRevision::publiclyVisible()
            ->with(['post.translations' => fn ($query) => $query->where('locale', $locale)])
            // Approvals recorded before approval times were saved follow the dated approvals.
            ->orderByRaw('approved_at IS NULL')
            ->latest('approved_at')
            ->latest('id');
    }

    private function comparisonUrl(RodongRevision $revision, Post $post, string $locale, bool $absolute = true): string
    {
        return route('posts.show', ['locale' => $locale, 'post' => $post], absolute: $absolute)
            .'#'.$revision->comparisonAnchor();
    }
}
