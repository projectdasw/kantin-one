<?php

namespace App\Filament\Resources\Showcases\Pages;

use App\Filament\Resources\Showcases\ShowcaseResource;
use App\Models\Showcase;
use Filament\Resources\Pages\CreateRecord;

class CreateShowcase extends CreateRecord
{
    protected static string $resource = ShowcaseResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['code'] = filled($data['code'] ?? null)
            ? $data['code']
            : Showcase::generateCode();
        $data['is_active'] = true;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        session()->put('showcases.selected_showcase_id', $this->record->getKey());

        return ShowcaseResource::getUrl('view', panel: 'admin');
    }
}
