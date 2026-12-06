<?php

use App\Http\Controllers\CalendarController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\GlossaryController;
use App\Http\Controllers\LaunchesController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MarketPricesController;
use App\Http\Controllers\NkAlertController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SourcesController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

Route::get('/', FeedController::class)->name('home');
Route::get('search', SearchController::class)->name('search');
Route::get('posts/{post}', [PostController::class, 'show'])->name('posts.show');
Route::post('locale', LocaleController::class)->name('locale.update');

// Pages written in Markdown: resources/content/pages/{page}/{locale}.md
Route::get('about', PageController::class)->defaults('page', 'about')->name('about');
Route::get('editorial-policy', PageController::class)->defaults('page', 'editorial-policy')->name('editorial-policy');
Route::get('how-to-help', PageController::class)->defaults('page', 'how-to-help')->name('how-to-help');
Route::get('updates', PageController::class)->defaults('page', 'updates')->name('updates');
Route::get('sources', SourcesController::class)->name('sources');
Route::get('glossary', GlossaryController::class)->name('glossary');
Route::get('calendar', CalendarController::class)->name('calendar');
Route::get('market-prices', MarketPricesController::class)->name('market-prices');
Route::get('launches', LaunchesController::class)->name('launches');
Route::get('nk-alert/latest', NkAlertController::class)->name('nk-alert.latest');
Route::get('team', TeamController::class)->name('team');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
