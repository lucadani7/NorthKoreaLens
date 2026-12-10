<?php

use App\Http\Controllers\CalendarController;
use App\Http\Controllers\EditorialReportsController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\GeographyController;
use App\Http\Controllers\GlossaryController;
use App\Http\Controllers\LaunchesController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\LocalizedRedirectController;
use App\Http\Controllers\MarketPricesController;
use App\Http\Controllers\NkAlertController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PropagandaStatisticsController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\RodongRewindController;
use App\Http\Controllers\RssController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SourcesController;
use App\Http\Controllers\TeamController;
use App\Support\LocalizedUrl;
use Illuminate\Support\Facades\Route;

// Public pages have the language in the address: /ro/glossary, /de/posts/12. One address per
// language lets search engines index every translation. The names stay the same (route('home')),
// and the language comes from the page the visitor is on (see SetLocale).
Route::prefix('{locale}')
    ->where(['locale' => implode('|', LocalizedUrl::locales())])
    ->group(function () {
        Route::get('/', FeedController::class)->middleware('cache.headers:private;no_store')->name('home');
        Route::get('search', SearchController::class)->name('search');
        Route::get('rss', RssController::class)->name('rss');
        Route::get('posts/{post}', [PostController::class, 'show'])->middleware('cache.headers:private;no_store')->name('posts.show');
        // Pages written in Markdown: resources/content/pages/{page}/{locale}.md
        Route::get('about', PageController::class)->defaults('page', 'about')->name('about');
        Route::get('editorial-policy', PageController::class)->defaults('page', 'editorial-policy')->name('editorial-policy');
        Route::get('how-to-help', PageController::class)->defaults('page', 'how-to-help')->name('how-to-help');
        Route::get('updates', PageController::class)->defaults('page', 'updates')->name('updates');
        Route::get('sources', SourcesController::class)->name('sources');
        Route::get('propaganda/rodong-rewind/rss', [RodongRewindController::class, 'rss'])->name('propaganda.rodong-rewind-rss');
        Route::get('propaganda/rodong-rewind', RodongRewindController::class)->name('propaganda.rodong-rewind');
        Route::get('propaganda/statistics', PropagandaStatisticsController::class)->name('propaganda.statistics');
        Route::get('geography', GeographyController::class)->name('geography');
        Route::get('glossary', GlossaryController::class)->name('glossary');
        Route::get('calendar', CalendarController::class)->name('calendar');
        Route::get('market-prices', MarketPricesController::class)->name('market-prices');
        Route::get('launches', LaunchesController::class)->name('launches');
        Route::get('team', TeamController::class)->name('team');
        Route::get('editorial-reports/new', [EditorialReportsController::class, 'create'])->name('editorial-reports.create');
        Route::post('editorial-reports', [EditorialReportsController::class, 'store'])->middleware('throttle:5,1')->name('editorial-reports.store');
        Route::get('editorial-reports', [EditorialReportsController::class, 'index'])->name('editorial-reports.index');
    });

// The same pages without the language in the address redirect to the visitor's language.
foreach (LocalizedUrl::LEGACY_PATHS as $path) {
    Route::get($path, LocalizedRedirectController::class);
}

Route::post('locale', LocaleController::class)->name('locale.update');
Route::get('nk-alert/latest', NkAlertController::class)->name('nk-alert.latest');

Route::get('sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('sitemap-pages.xml', [SitemapController::class, 'pages'])->name('sitemap.pages');
Route::get('sitemap-posts-{page}.xml', [SitemapController::class, 'posts'])->where('page', '[0-9]+')->name('sitemap.posts');
Route::get('robots.txt', RobotsController::class)->name('robots');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
