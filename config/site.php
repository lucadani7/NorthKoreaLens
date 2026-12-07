<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Report a mistake
    |--------------------------------------------------------------------------
    |
    | A Google Form where readers report a mistake. Empty: the link in the footer is not shown.
    | The page field is the form's name for the page address ("entry.123456789", from a pre-filled
    | link of the form); with it, the form opens with the page the reader was on already filled in.
    |
    */

    'report_url' => env('REPORT_FORM_URL'),

    'report_page_field' => env('REPORT_FORM_PAGE_FIELD'),

];
