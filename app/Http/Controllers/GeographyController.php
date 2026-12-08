<?php

namespace App\Http\Controllers;

use App\Data\PageData;
use Inertia\Inertia;
use Inertia\Response;

class GeographyController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('geography', [
            'page' => PageData::load('geography', app()->getLocale()),
            'activeCategory' => 'geography',
        ]);
    }
}
