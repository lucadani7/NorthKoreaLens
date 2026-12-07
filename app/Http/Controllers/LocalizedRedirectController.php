<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Public pages have the language in the address (/ro/glossary). An address without it, such as
 * an old link or one typed by hand, goes to the same page in the language of the visitor: their
 * account, then their saved choice, then the default. It depends on the visitor, so the redirect
 * is temporary.
 */
class LocalizedRedirectController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $path = $request->path() === '/' ? '' : '/'.$request->path();
        $query = $request->getQueryString();

        return redirect('/'.app()->getLocale().$path.($query !== null ? '?'.$query : ''));
    }
}
