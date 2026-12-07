<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/** robots.txt: everything may be indexed, and the sitemap says where to start. */
class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        return response("User-agent: *\nDisallow:\n\nSitemap: ".route('sitemap')."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
