<?php

namespace App\Filament\Resources\CanteenRelocations\Pages;

use App\Filament\Resources\CanteenRelocations\CanteenRelocationResource;
use App\Filament\Resources\Canteens\CanteenResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageCanteenRelocations extends ManageRecords
{
    protected static string $resource = CanteenRelocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToRelocation')
                ->label('Kembali ke relokasi')
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(fn (): string => CanteenResource::getUrl('relocation', panel: 'admin')),
        ];
    }
}
