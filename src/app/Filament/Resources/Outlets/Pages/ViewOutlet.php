<?php

namespace App\Filament\Resources\Outlets\Pages;

use App\Filament\Resources\Outlets\OutletResource;
use App\Models\Outlet;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewOutlet extends ViewRecord
{
    protected static string $resource = OutletResource::class;

    public function getTitle(): string
    {
        return __('Detail outlet');
    }

    public function mount(int|string $record = ''): void
    {
        $selectedOutletId = session('outlets.selected_outlet_id');

        if (blank($selectedOutletId)) {
            $this->redirect(OutletResource::getUrl('index', ['menu' => 'master'], panel: 'admin'));

            return;
        }

        parent::mount($selectedOutletId);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label(__('Kembali'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(OutletResource::getUrl('index', ['menu' => 'master'], panel: 'admin')),
            EditAction::make()
                ->label(__('Edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (Outlet $record): bool => ! $record->trashed() && $record->is_active),
        ];
    }
}
