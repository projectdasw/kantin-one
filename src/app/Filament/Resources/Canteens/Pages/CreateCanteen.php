<?php

namespace App\Filament\Resources\Canteens\Pages;

use App\Filament\Resources\Canteens\CanteenResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCanteen extends CreateRecord
{
    protected static string $resource = CanteenResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['is_active'] = true;

        return $data;
    }
}
