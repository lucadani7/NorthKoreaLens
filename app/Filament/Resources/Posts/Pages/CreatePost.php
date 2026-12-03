<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Posts\Schemas\PostForm;
use Filament\Resources\Pages\CreateRecord;

class CreatePost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    /** Posts without a source are written by the team member who creates them. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = PostForm::normalizeImageUpload($data);

        if (empty($data['source_id'])) {
            $data['user_id'] = auth()->id();
        }

        return $data;
    }
}
