<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use Filament\Resources\Pages\CreateRecord;

class CreateCategory extends CreateRecord
{
    protected static string $resource = CategoryResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['code'] = filled($data['code'] ?? null)
            ? $data['code']
            : Category::generateCode();
        $data['is_active'] = true;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        session()->put('categories.selected_category_id', $this->record->getKey());

        return CategoryResource::getUrl('view', panel: 'admin');
    }
}
