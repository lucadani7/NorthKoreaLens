<?php

return [
    /* How the link checker introduces itself to the sites it visits. */
    'user_agent' => env('LINKS_USER_AGENT', 'NKLensLinkChecker/1.0 (+https://github.com/lucadani7/NorthKoreaLens)'),

    /* Seconds to wait for a site. */
    'timeout' => 15,

    /* A pause after every request, in milliseconds, so that no site is hurried. */
    'delay_ms' => 500,

    /* How many redirects are followed before a link counts as broken. */
    'max_redirects' => 5,

    /*
     * After how many weekly runs in a row a dead or unreachable link is reported to the owner's phone.
     * One failure may be a site that was down for a minute.
     */
    'alert_after' => 2,

    /* Addresses that are never visited. Sites under .kp are skipped as well, always. */
    'skip_hosts' => ['localhost', '127.0.0.1'],
];
