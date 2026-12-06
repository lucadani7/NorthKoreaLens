<?php

namespace App\Filament\Resources\LaunchEvents\Pages;

use App\Filament\Resources\LaunchEvents\LaunchEventResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLaunchEvent extends CreateRecord
{
    protected static string $resource = LaunchEventResource::class;
}
