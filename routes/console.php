<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pull new articles from every source's RSS feed once an hour.
Schedule::command('feeds:fetch')->hourly()->withoutOverlapping();

// Group new reports hourly and revisit the archive overnight.
Schedule::command('news:group-events --recent')->hourlyAt(20)->withoutOverlapping();
Schedule::command('news:group-events')->dailyAt('03:40')->withoutOverlapping();

// Send Rodong Sinmun posts to the Unspun service again when their text could not be read.
Schedule::command('posts:unspin')->dailyAt('04:17')->withoutOverlapping();

// Propose black market prices from new Daily NK market reports; a person accepts them in the admin panel.
Schedule::command('market-prices:scan')->dailyAt('05:23')->withoutOverlapping();

// Read the news feeds (Yonhap, NHK) and the USGS earthquake feed for missile launches, every minute.
Schedule::command('nk-alert:scan')->everyMinute()->withoutOverlapping();

// Visit the external links of the site and the "original article" of 100 posts a week, and tell the owner about the dead ones.
Schedule::command('links:check --posts=100')->weeklyOn(0, '04:41')->withoutOverlapping();

// Compare the original Rodong Sinmun articles for editorial review.
Schedule::command('rodong-rewind:check')->cron(config('rodong-rewind.cron'))->withoutOverlapping();
