<?php

return [

    /*
    | The visitor's country when Cloudflare's CF-IPCountry header is missing,
    | e.g. "KR" to see the site as a visitor from South Korea does. Leave it
    | empty in production. Enable IP Geolocation at Cloudflare and restrict
    | direct origin access to the trusted proxy, which supplies CF-IPCountry.
    | CDN cache rules must honor the origin's private, no-store responses.
    */
    'visitor_country' => env('NK_LENS_VISITOR_COUNTRY'),

];
