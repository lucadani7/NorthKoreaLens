<?php

return [
    /*
     * Whether nk-alert:scan reads the feeds at all. Set NK_ALERT_SCAN=false to stop the scanner.
     */
    'scan' => (bool) env('NK_ALERT_SCAN', true),

    /*
     * Whether the scanner may confirm a launch on its own, when two different outlets report it within
     * a few minutes. Set NK_ALERT_AUTO=false to make every launch wait for a person (the kill switch).
     */
    'auto_confirm' => (bool) env('NK_ALERT_AUTO', true),

    /* How long after the first report a second outlet still confirms it, in minutes. */
    'confirm_within_minutes' => 30,

    /* Reports older than this are ignored, in minutes (so a first run does not fill the log with old news). */
    'max_age_minutes' => 90,

    /* After how many minutes in a row a failing feed sends a message to the owner's phone. */
    'feed_failure_alert_after' => 10,

    /* The most launches the scanner may add in one hour. More than that looks like a misfiring pattern. */
    'max_new_per_hour' => 3,

    /*
     * The owner's phone, through ntfy. NTFY_TOPIC is a long name nobody can guess, set only in .env;
     * without it no message is sent.
     */
    'ntfy' => [
        'server' => env('NTFY_SERVER', 'https://ntfy.sh'),
        'topic' => env('NTFY_TOPIC'),
    ],

    /* The news feeds, read once a minute. */
    'feeds' => [
        ['name' => 'Yonhap', 'url' => 'https://en.yna.co.kr/RSS/news.xml'],
        ['name' => 'NHK', 'url' => 'https://www.nhk.or.jp/rss/news/cat6.xml'],
    ],

    /* Earthquakes of magnitude 4.5 and up, for explosions near the Punggye-ri test site. */
    'seismic_feed' => 'https://earthquake.usgs.gov/earthquakes/feed/v1.0/summary/4.5_hour.geojson',
];
