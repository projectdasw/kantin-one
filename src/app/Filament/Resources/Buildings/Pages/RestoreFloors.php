<?php

namespace App\Filament\Resources\Buildings\Pages;

use App\Filament\Resources\Buildings\BuildingResource;
use App\Models\Building;
use App\Models\Floor;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RestoreFloors extends Page implements HasActions, HasTable
{
    use InteractsWithActions;
    use InteractsWithTable;

    protected static string $resource = BuildingResource::class;

    protected static ?string $title = 'Pemulihan lantai';

    protected string $view = 'filament.resources.buildings.pages.restore-floors';

    public static function canAccess(array $parameters = []): bool
    {
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Data lantai terhapus')
            ->description('Daftar lantai yang telah dihapus pada gedung/lahan yang masih aktif.')
            ->query(
                fn (): Builder => Floor::query()
                    ->onlyTrashed()
                    ->with('building')
                    ->whereHas(
                        'building',
                        fn (Builder $query): Builder => $query
                            ->where('is_active', true)
                            ->whereNull('deleted_at'),
                    )
                    ->latest('deleted_at'),
            )
            ->columns([
                TextColumn::make('building.code')
                    ->label('Kode gedung')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('building.name')
                    ->label('Nama gedung/lahan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label('Kode lantai')
                    ->badge()
                    ->color('info')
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
                TextColumn::make('deleted_at')
                    ->label('Dihapus')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('building_id')
                    ->label('Gedung')
                    ->placeholder('Semua gedung')
                    ->options(
                        fn (): array => Building::query()
                            ->where('is_active', true)
                            ->whereHas('floors', fn (Builder $query): Builder => $query->onlyTrashed())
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
                RestoreAction::make()
                    ->label('Pulihkan')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->tooltip('Pulihkan lantai')
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-success users-action-button',
                        'title' => 'Pulihkan lantai',
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => 'Pulihkan lantai',
                    ], merge: true)
                    ->successNotificationTitle('Lantai berhasil dipulihkan.')
                    ->action(function (Floor $record): void {
                        $building = $record->building()->withTrashed()->first();

                        if (! $building || ! $building->is_active || $building->trashed()) {
                            Notification::make()
                                ->danger()
                                ->title('Lantai tidak dapat dipulihkan karena gedung induk belum aktif.')
                                ->body('Aktifkan atau pulihkan gedung terlebih dahulu.')
                                ->send();

                            return;
                        }

                        $record->deleted_with_building = false;
                        $record->restore();
                    }),
                ForceDeleteAction::make()
                    ->label('Hapus permanen')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedXMark)
                    ->tooltip('Hapus permanen')
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-danger users-action-button',
                        'title' => 'Hapus permanen',
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => 'Hapus permanen',
                    ], merge: true)
                    ->successNotificationTitle('Lantai berhasil dihapus permanen.')
                    ->action(function (Floor $record): void {
                        $record->forceDelete();
                    }),
            ])
            ->emptyStateHeading('Belum ada data lantai terhapus')
            ->emptyStateDescription('Tidak ada lantai yang sedang berada di halaman pemulihan.')
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25, 50]);
    }
}
