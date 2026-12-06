<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pull new articles from every source's RSS feed once an hour.
Schedule::command('feeds:fetch')->hourly()->withoutOverlapping();

// Send Rodong Sinmun posts to the Unspun service again when their text could not be read.
Schedule::command('posts:unspin')->dailyAt('04:17')->withoutOverlapping();

// Propose black market prices from new Daily NK market reports; a person accepts them in the admin panel.
Schedule::command('market-prices:scan')->dailyAt('05:23')->withoutOverlapping();

// Read the news feeds (Yonhap, NHK) and the USGS earthquake feed for missile launches, every minute.
Schedule::command('nk-alert:scan')->everyMinute()->withoutOverlapping();
