<?php

namespace App\Filament\Resources\Tenants\Pages;

use App\Filament\Resources\Tenants\TenantResource;
use App\Models\Tenant;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewTenant extends ViewRecord
{
    protected static string $resource = TenantResource::class;

    public function getTitle(): string
    {
        return __('Detail tenant');
    }

    public function mount(int|string $record = ''): void
    {
        $selectedTenantId = session('tenants.selected_tenant_id');

        if (blank($selectedTenantId)) {
            $this->redirect(TenantResource::getUrl('index', ['menu' => 'master'], panel: 'admin'));

            return;
        }

        parent::mount($selectedTenantId);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label(__('Kembali'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(TenantResource::getUrl('index', ['menu' => 'master'], panel: 'admin')),
            EditAction::make()
                ->label(__('Edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (Tenant $record): bool => ! $record->trashed() && $record->is_active),
        ];
    }
}
