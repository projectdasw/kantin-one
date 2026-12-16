<?php

namespace App\Filament\Resources\Buildings\RelationManagers;

use App\Models\Floor;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FloorsRelationManager extends RelationManager
{
    protected static string $relationship = 'floors';

    protected static ?string $title = 'Daftar lantai';

    protected static ?string $modelLabel = 'lantai';

    protected static ?string $pluralModelLabel = 'lantai';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Kode lantai')
                    ->required()
                    ->maxLength(30)
                    ->disabled(fn (string $operation): bool => $operation === 'edit')
                    ->dehydrated(),
                TextInput::make('name')
                    ->label('Nama lantai')
                    ->required()
                    ->maxLength(255),
                Textarea::make('description')
                    ->label('Deskripsi')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode lantai')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama lantai')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Deskripsi')
                    ->placeholder('—')
                    ->limit(50)
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('is_active')
                    ->label('Status')
                    ->options([
                        1 => 'Aktif',
                        0 => 'Nonaktif',
                    ]),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah lantai')
                    ->icon(Heroicon::OutlinedPlus)
                    ->visible(fn (): bool => ! $this->getOwnerRecord()->trashed() && (bool) $this->getOwnerRecord()->is_active)
                    ->mutateDataUsing(function (array $data): array {
                        $data['is_active'] = true;

                        return $data;
                    }),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Detail')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedEye)
                    ->tooltip('Lihat detail lantai')
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-outline-primary users-action-button',
                        'title' => 'Lihat detail lantai',
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => 'Lihat detail lantai',
                    ], merge: true),
                EditAction::make()
                    ->label('Edit')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->tooltip('Edit lantai')
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-warning users-action-button',
                        'title' => 'Edit lantai',
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => 'Edit lantai',
                    ], merge: true)
                    ->visible(fn (Floor $record): bool => ! $record->trashed() && (bool) $this->getOwnerRecord()->is_active),
                Action::make('toggleStatus')
                    ->label(fn (Floor $record): string => $record->is_active ? 'Nonaktifkan' : 'Aktifkan')
                    ->iconButton()
                    ->tooltip(fn (Floor $record): string => $record->is_active ? 'Nonaktifkan lantai' : 'Aktifkan lantai')
                    ->extraAttributes(fn (Floor $record): array => [
                        'class' => 'btn btn-sm '.($record->is_active ? 'btn-danger' : 'btn-success').' users-action-button',
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => $record->is_active ? 'Nonaktifkan lantai' : 'Aktifkan lantai',
                        'title' => $record->is_active ? 'Nonaktifkan lantai' : 'Aktifkan lantai',
                    ], merge: true)
                    ->icon(fn (Floor $record): Heroicon => $record->is_active ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
                    ->color(fn (Floor $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->successNotificationTitle(fn (Floor $record): string => $record->is_active
                        ? 'Lantai berhasil diaktifkan kembali.'
                        : 'Lantai berhasil dinonaktifkan.')
                    ->action(function (Floor $record): void {
                        $record->update(['is_active' => ! $record->is_active]);
                    })
                    ->visible(fn (Floor $record): bool => ! $record->trashed() && (bool) $this->getOwnerRecord()->is_active),
                DeleteAction::make()
                    ->label('Hapus')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedTrash)
                    ->tooltip('Hapus lantai')
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-danger users-action-button',
                        'title' => 'Hapus lantai',
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => 'Hapus lantai',
                    ], merge: true)
                    ->visible(fn (Floor $record): bool => ! $record->trashed() && (bool) $this->getOwnerRecord()->is_active)
                    ->before(function (DeleteAction $action, Floor $record): void {
                        if ($record->tables()->exists()) {
                            Notification::make()
                                ->danger()
                                ->title('Lantai tidak dapat dihapus karena masih memiliki data meja.')
                                ->send();

                            $action->cancel();
                        }
                    }),
            ]);
    }
}
