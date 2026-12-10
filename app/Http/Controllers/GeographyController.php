<?php

namespace App\Http\Controllers;

use App\Data\PageData;
use App\Models\Category;
use App\Models\Post;
use App\Services\MapPlaces;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GeographyController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $locale = app()->getLocale();
        $selected = $request->query('place');
        $places = MapPlaces::names();
        abort_unless($selected === null || (is_string($selected) && isset($places[$selected])), 404);

        $place = $selected ?? array_key_first($places);
        $news = Post::feed()->whereHas('category', fn ($query) => $query->where('slug', Category::DEFAULT))
            ->atMapPlace($place)
            ->with(['translations' => fn ($query) => $query->where('locale', $locale)])
            ->limit(3)->get();

        return Inertia::render('geography', [
            'page' => PageData::load('geography', app()->getLocale()),
            'activeCategory' => 'geography',
            'activePlace' => $place,
            'centerOnPlace' => $selected !== null,
            'placeNews' => $news->map(fn (Post $post) => [
                'id' => $post->id,
                'title' => $post->localized('title', $locale),
                'publishedAt' => $post->published_at?->toIso8601String(),
            ])->all(),
        ]);
    }
}
