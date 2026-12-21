<?php

namespace App\Filament\Resources\Tenants\Pages;

use App\Filament\Resources\Tenants\TenantResource;
use App\Models\Tenant;
use Filament\Resources\Pages\CreateRecord;

class CreateTenant extends CreateRecord
{
    protected static string $resource = TenantResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['code'] = filled($data['code'] ?? null)
            ? $data['code']
            : Tenant::generateCode();
        $data['is_active'] = true;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        session()->put('tenants.selected_tenant_id', $this->record->getKey());

        return TenantResource::getUrl('view', panel: 'admin');
    }
}
