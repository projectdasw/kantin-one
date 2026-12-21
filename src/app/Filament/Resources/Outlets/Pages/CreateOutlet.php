<?php

namespace App\Filament\Resources\Outlets\Pages;

use App\Filament\Resources\Outlets\OutletResource;
use App\Models\Outlet;
use Filament\Resources\Pages\CreateRecord;

class CreateOutlet extends CreateRecord
{
    protected static string $resource = OutletResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['code'] = filled($data['code'] ?? null)
            ? $data['code']
            : Outlet::generateCode();
        $data['is_active'] = true;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        session()->put('outlets.selected_outlet_id', $this->record->getKey());

        return OutletResource::getUrl('view', panel: 'admin');
    }
}
