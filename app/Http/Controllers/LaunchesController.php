<?php

namespace App\Http\Controllers;

use App\Data\LaunchCounterData;
use App\Data\LaunchData;
use App\Data\PageData;
use App\Models\Category;
use App\Models\LaunchEvent;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The missile launch log: an introduction in Markdown (resources/content/pages/launches), the counter
 * and every launch with its sources. Retracted launches are not shown.
 */
class LaunchesController extends Controller
{
    public function __invoke(): Response
    {
        $launches = LaunchEvent::visible()
            ->orderByDesc('launched_on')
            ->orderByDesc('launched_at')
            ->get();

        return Inertia::render('launches', [
            'page' => PageData::load('launches', app()->getLocale()),
            'counter' => LaunchCounterData::current(),
            'launches' => $launches->map(fn (LaunchEvent $launch) => LaunchData::fromModel($launch))->all(),
            // The log belongs to the Missiles and nuclear program section, where it is a tag next to the topics.
            'activeCategory' => Category::MISSILES_NUCLEAR,
        ]);
    }
}
