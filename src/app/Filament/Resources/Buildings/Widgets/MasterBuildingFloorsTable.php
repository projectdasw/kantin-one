<?php

namespace App\Filament\Resources\Buildings\Widgets;

use App\Models\Building;
use App\Models\Floor;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;

class MasterBuildingFloorsTable extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    #[On('inactive-buildings-updated')]
    #[On('deleted-buildings-updated')]
    public function refreshTable(): void
    {
        $this->resetTable();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Data lantai'))
            ->description(__('Daftar seluruh lantai yang terdaftar pada master gedung/lahan.'))
            ->query(
                fn (): Builder => Floor::query()
                    ->with('building')
                    ->whereHas(
                        'building',
                        fn (Builder $query): Builder => $query->whereNull('deleted_at'),
                    )
                    ->latest('created_at'),
            )
            ->columns([
                TextColumn::make('building.code')
                    ->label(__('Kode gedung'))
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('building.name')
                    ->label(__('Nama gedung/lahan'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label(__('Kode lantai'))
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('Nama lantai'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label(__('Deskripsi'))
                    ->placeholder('—')
                    ->limit(50)
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label(__('Aktif'))
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label(__('Dibuat'))
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('building_id')
                    ->label(__('Gedung'))
                    ->placeholder(__('Semua gedung'))
                    ->options(
                        fn (): array => Building::query()
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all(),
                    )
                    ->searchable(),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(1)
            ->filtersFormWidth('lg')
            ->deferFilters(false)
            ->recordActions([
                ViewAction::make()
                    ->label(__('Detail'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedEye)
                    ->tooltip(__('Lihat detail lantai'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-outline-primary users-action-button',
                        'title' => __('Lihat detail lantai'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Lihat detail lantai'),
                    ], merge: true)
                    ->visible(fn (Floor $record): bool => ! $record->trashed() && $record->is_active)
                    ->schema([
                        Section::make(__('Informasi lantai'))
                            ->schema([
                                TextEntry::make('building.name')
                                    ->label(__('Gedung/lahan'))
                                    ->placeholder('—'),
                                TextEntry::make('code')
                                    ->label(__('Kode lantai'))
                                    ->badge()
                                    ->color('info'),
                                TextEntry::make('name')
                                    ->label(__('Nama lantai')),
                                TextEntry::make('is_active')
                                    ->label(__('Status'))
                                    ->badge()
                                    ->formatStateUsing(fn (?bool $state): string => $state ? __('Aktif') : __('Nonaktif'))
                                    ->color(fn (?bool $state): string => $state ? 'success' : 'gray'),
                                TextEntry::make('description')
                                    ->label(__('Deskripsi'))
                                    ->placeholder('—')
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),
                    ]),
                EditAction::make()
                    ->label(__('Edit'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->tooltip(__('Edit lantai'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-warning users-action-button',
                        'title' => __('Edit lantai'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Edit lantai'),
                    ], merge: true)
                    ->visible(fn (Floor $record): bool => ! $record->trashed() && (bool) $record->building?->is_active && $record->is_active)
                    ->schema([
                        TextInput::make('code')
                            ->label(__('Kode lantai'))
                            ->required()
                            ->maxLength(30)
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('name')
                            ->label(__('Nama lantai'))
                            ->required()
                            ->maxLength(255),
                        Textarea::make('description')
                            ->label(__('Deskripsi'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Action::make('toggleStatus')
                    ->label(fn (Floor $record): string => $record->is_active ? __('Nonaktifkan') : __('Aktifkan'))
                    ->iconButton()
                    ->tooltip(fn (Floor $record): string => $record->is_active ? __('Nonaktifkan lantai') : __('Aktifkan lantai'))
                    ->extraAttributes(fn (Floor $record): array => [
                        'class' => 'btn btn-sm '.($record->is_active ? 'btn-danger' : 'btn-success').' users-action-button',
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => $record->is_active ? __('Nonaktifkan lantai') : __('Aktifkan lantai'),
                        'title' => $record->is_active ? __('Nonaktifkan lantai') : __('Aktifkan lantai'),
                    ], merge: true)
                    ->icon(fn (Floor $record): Heroicon => $record->is_active ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
                    ->color(fn (Floor $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->successNotificationTitle(fn (Floor $record): string => $record->is_active
                        ? __('Lantai berhasil diaktifkan kembali.')
                        : __('Lantai berhasil dinonaktifkan.'))
                    ->action(function (Floor $record): void {
                        $record->update(['is_active' => ! $record->is_active]);
                    })
                    ->visible(fn (Floor $record): bool => ! $record->trashed() && (bool) $record->building?->is_active),
                DeleteAction::make()
                    ->label(__('Hapus'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedTrash)
                    ->tooltip(__('Hapus lantai'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-danger users-action-button',
                        'title' => __('Hapus lantai'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Hapus lantai'),
                    ], merge: true)
                    ->visible(fn (Floor $record): bool => ! $record->trashed() && (bool) $record->building?->is_active && ! $record->is_active)
                    ->before(function (DeleteAction $action, Floor $record): void {
                        if ($record->tables()->exists()) {
                            Notification::make()
                                ->danger()
                                ->title(__('Lantai tidak dapat dihapus karena masih memiliki data meja.'))
                                ->send();

                            $action->cancel();
                        }
                    }),
                Action::make('inactiveBuildingBadge')
                    ->label(__('Gedung nonaktif'))
                    ->badge()
                    ->color('gray')
                    ->disabled()
                    ->extraAttributes(['style' => 'pointer-events: none; cursor: default; opacity: 1;'])
                    ->visible(fn (Floor $record): bool => ! $record->trashed() && ! (bool) $record->building?->is_active),
            ])
            ->emptyStateHeading(__('Belum ada data lantai'))
            ->emptyStateDescription(__('Belum ada lantai yang terdaftar pada gedung/lahan.'))
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25, 50]);
    }
}
