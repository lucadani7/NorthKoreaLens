<?php

namespace App\Filament\Resources\LinkChecks\Pages;

use App\Filament\Resources\LinkChecks\LinkCheckResource;
use Filament\Resources\Pages\ListRecords;

class ListLinkChecks extends ListRecords
{
    protected static string $resource = LinkCheckResource::class;

    public function getSubheading(): string
    {
        return 'Found by the weekly check (php artisan links:check). Dead: the page is gone. Unreachable: the site did not answer. '
            .'Fix the link where it is used, and the row goes away at the next check; "Forget" removes it now. '
            .'Blocked links (sites that refuse robots) are listed with the filter: open them by hand now and then.';
    }
}
