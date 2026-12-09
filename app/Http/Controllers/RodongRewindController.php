<?php

namespace App\Http\Controllers;

use App\Data\PaginationData;
use App\Enums\RodongChangeType;
use App\Models\RodongRevision;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RodongRewindController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $locale = app()->getLocale();
        $requestedType = $request->query('type');
        $type = is_string($requestedType) ? RodongChangeType::tryFrom($requestedType) : null;

        $revisions = RodongRevision::publiclyVisible()
            ->when($type, fn ($query, RodongChangeType $selected) => $query->where('change_type', $selected->value))
            ->with(['post.translations' => fn ($query) => $query->where('locale', $locale)])
            // Approvals recorded before approval times were saved follow the dated approvals.
            ->orderByRaw('approved_at IS NULL')
            ->latest('approved_at')
            ->latest('id')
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
                        'comparisonUrl' => route('posts.show', ['locale' => $locale, 'post' => $post], absolute: false)
                            .'#'.$revision->comparisonAnchor(),
                    ];
                })->filter()->values()->all(),
            'pagination' => PaginationData::fromPaginator($revisions),
        ]);
    }
}
