<?php

namespace App\Filament\Resources\LaunchEvents\Pages;

use App\Filament\Resources\LaunchEvents\LaunchEventResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLaunchEvents extends ListRecords
{
    protected static string $resource = LaunchEventResource::class;

    public function getSubheading(): string
    {
        return 'Confirm a launch only when the JCS or the Japanese government says so, or when two different news outlets report it. '
            .'Only confirmed ballistic launches reset the counter. If a launch was a mistake, use Retract: it stays in the log with a note.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
