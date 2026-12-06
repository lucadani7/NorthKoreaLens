<?php

namespace App\Filament\Resources\LaunchEvents\Pages;

use App\Filament\Resources\LaunchEvents\LaunchEventResource;
use Filament\Resources\Pages\EditRecord;

class EditLaunchEvent extends EditRecord
{
    protected static string $resource = LaunchEventResource::class;
}
