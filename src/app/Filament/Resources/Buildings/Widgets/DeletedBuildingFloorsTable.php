<?php

namespace App\Filament\Resources\Buildings\Widgets;

use App\Models\Building;
use App\Models\Floor;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;

class DeletedBuildingFloorsTable extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    #[On('deleted-buildings-updated')]
    public function refreshTable(): void
    {
        $this->resetTable();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Data lantai gedung terhapus'))
            ->description(__('Daftar seluruh lantai yang dimiliki oleh gedung/lahan di halaman pemulihan.'))
            ->query(
                fn (): Builder => Floor::query()
                    ->withTrashed()
                    ->with(['building' => fn ($query) => $query->withTrashed()])
                    ->whereHas(
                        'building',
                        fn (Builder $query): Builder => $query->onlyTrashed(),
                    )
                    ->latest('deleted_at'),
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
                TextColumn::make('deleted_at')
                    ->label(__('Dihapus'))
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status_indicator')
                    ->label(__('Aksi'))
                    ->badge()
                    ->state(function (Floor $record): array {
                        return $record->trashed()
                            ? [__('Dihapus'), __('Gedung terhapus')]
                            : [__('Gedung terhapus')];
                    })
                    ->color(fn (string $state): string => match ($state) {
                        __('Dihapus') => 'danger',
                        __('Gedung terhapus') => 'warning',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('building_id')
                    ->label(__('Gedung'))
                    ->placeholder(__('Semua gedung'))
                    ->options(
                        fn (): array => Building::onlyTrashed()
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
            ->recordActions([])
            ->emptyStateHeading(__('Belum ada data lantai'))
            ->emptyStateDescription(__('Tidak ada lantai yang dimiliki oleh gedung/lahan di halaman pemulihan.'))
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25, 50]);
    }
}
