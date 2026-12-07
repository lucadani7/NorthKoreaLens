<?php

namespace App\Filament\Resources\EditorialReports\Pages;

use App\Filament\Resources\EditorialReports\EditorialReportResource;
use Filament\Resources\Pages\ListRecords;

class ListEditorialReports extends ListRecords
{
    protected static string $resource = EditorialReportResource::class;

    public function getSubheading(): string
    {
        return 'Review the report and its context before deciding. Only public, reviewed reports appear in the public journal; rejection requires a reason.';
    }
}
