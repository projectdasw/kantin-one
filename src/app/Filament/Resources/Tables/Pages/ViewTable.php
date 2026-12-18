<?php

namespace App\Filament\Resources\Tables\Pages;

use App\Filament\Resources\Tables\TableResource;
use App\Models\Table;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewTable extends ViewRecord
{
    protected static string $resource = TableResource::class;

    protected static ?string $title = 'Detail meja';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali')
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(TableResource::getUrl('index', ['menu' => 'master'], panel: 'admin')),
            EditAction::make()
                ->label('Edit')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (Table $record): bool => ! $record->trashed() && $record->is_active),
        ];
    }
}
