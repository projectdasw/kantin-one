<?php

namespace App\Filament\Resources\Buildings;

use App\Filament\Resources\Buildings\Pages\CreateBuilding;
use App\Filament\Resources\Buildings\Pages\ManageBuildings;
use App\Filament\Resources\Buildings\Pages\RestoreFloors;
use App\Filament\Resources\Buildings\Pages\ViewBuilding;
use App\Filament\Resources\Buildings\RelationManagers\FloorsRelationManager;
use App\Models\Building;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\DB;

class BuildingResource extends Resource
{
    protected static ?string $model = Building::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'gedung/lahan';

    protected static ?string $pluralModelLabel = 'gedung/lahan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')->label('Kode')->required()->maxLength(30)->unique(ignoreRecord: true),
                TextInput::make('name')->label('Nama gedung/lahan')->required()->maxLength(255),
                Textarea::make('description')->label('Deskripsi')->rows(3)->columnSpanFull(),
                Toggle::make('is_active')->label('Aktif')->default(true)->hiddenOn('create'),
                Repeater::make('floors')->label('Lantai')->relationship()->schema([
                    TextInput::make('code')->label('Kode lantai')->required()->maxLength(30),
                    TextInput::make('name')->label('Nama lantai')->required()->maxLength(255),
                    Textarea::make('description')->label('Deskripsi')->rows(2)->columnSpanFull(),
                    Toggle::make('is_active')->label('Aktif')->default(true)->hiddenOn('create'),
                ])->columns(2)->columnSpanFull()->collapsed(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi gedung/lahan')
                    ->schema([
                        TextEntry::make('code')
                            ->label('Kode'),
                        TextEntry::make('name')
                            ->label('Nama gedung/lahan'),
                        TextEntry::make('floors_count')
                            ->label('Jumlah lantai')
                            ->state(fn (Building $record): int => $record->floors()->count())
                            ->badge()
                            ->color('info'),
                        TextEntry::make('is_active')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (?bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                            ->color(fn (?bool $state): string => $state ? 'success' : 'gray'),
                        TextEntry::make('description')
                            ->label('Deskripsi')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('Riwayat')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Dibuat')
                            ->dateTime('d M Y H:i')
                            ->placeholder('—'),
                        TextEntry::make('updated_at')
                            ->label('Terakhir diperbarui')
                            ->dateTime('d M Y H:i')
                            ->placeholder('—'),
                        TextEntry::make('deleted_at')
                            ->label('Dihapus')
                            ->dateTime('d M Y H:i')
                            ->placeholder('—'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $filters = [];

        $livewire = $table->getLivewire();
        $showingDeletedRecords = $livewire instanceof ManageBuildings
            && $livewire->isShowingDeletedRecords();
        $showingInactiveRecords = $livewire instanceof ManageBuildings
            && $livewire->isShowingInactiveRecords();
        $isMasterMenu = ! ($livewire instanceof ManageBuildings) || $livewire->menu === 'master';

        if (! $showingDeletedRecords && ! $showingInactiveRecords) {
            $filters[] = SelectFilter::make('is_active')->label('Status')->options([1 => 'Aktif', 0 => 'Nonaktif']);
        }

        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama gedung/lahan')->searchable()->sortable(),
                TextColumn::make('floors_count')
                    ->counts([
                        'floors' => fn (Builder $query): Builder => $showingDeletedRecords
                            ? $query->withTrashed()
                            : $query,
                    ])
                    ->label('Lantai')
                    ->badge()
                    ->color('info'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y')->sortable(),
                TextColumn::make('deleted_at')->label('Dihapus')->dateTime('d M Y H:i')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters($filters)
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->filtersFormWidth('lg')
            ->deferFilters(false)
            ->recordActions([
                ViewAction::make()
                    ->label('Detail')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedEye)
                    ->tooltip('Lihat detail gedung/lahan')
                    ->extraAttributes(['class' => 'btn btn-sm btn-outline-primary users-action-button', 'title' => 'Lihat detail gedung/lahan', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Lihat detail gedung/lahan'], merge: true)
                    ->visible(fn (Building $record): bool => ! $record->trashed() && $record->is_active),
                EditAction::make()
                    ->label('Edit')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->tooltip('Edit gedung/lahan')
                    ->extraAttributes(['class' => 'btn btn-sm btn-warning users-action-button', 'title' => 'Edit gedung/lahan', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Edit gedung/lahan'], merge: true)
                    ->visible(fn (Building $record): bool => ! $record->trashed() && $record->is_active)
                    ->after(function (Building $record, $livewire): void {
                        if ($record->wasChanged('is_active')) {
                            $record->floors()->update(['is_active' => $record->is_active]);
                            $livewire->dispatch('inactive-buildings-updated');
                        }
                    }),
                Action::make('toggleStatus')
                    ->label(fn (Building $record): string => $record->is_active ? 'Nonaktifkan' : 'Aktifkan')
                    ->iconButton()
                    ->tooltip(fn (Building $record): string => $record->is_active ? 'Nonaktifkan gedung/lahan' : 'Aktifkan gedung/lahan')
                    ->extraAttributes(fn (Building $record): array => [
                        'class' => 'btn btn-sm '.($record->is_active ? 'btn-danger' : 'btn-success').' users-action-button',
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => $record->is_active ? 'Nonaktifkan gedung/lahan' : 'Aktifkan gedung/lahan',
                        'title' => $record->is_active ? 'Nonaktifkan gedung/lahan' : 'Aktifkan gedung/lahan',
                    ], merge: true)
                    ->icon(fn (Building $record): Heroicon => $record->is_active ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
                    ->color(fn (Building $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->successNotificationTitle(fn (Building $record): string => $record->is_active
                        ? 'Gedung/lahan berhasil diaktifkan kembali.'
                        : 'Gedung/lahan berhasil dinonaktifkan.')
                    ->action(function (Building $record, $livewire): void {
                        $nextStatus = ! $record->is_active;

                        DB::transaction(function () use ($record, $nextStatus): void {
                            $record->update(['is_active' => $nextStatus]);
                            $record->floors()->update(['is_active' => $nextStatus]);
                        });

                        $livewire->dispatch('inactive-buildings-updated');
                    })
                    ->visible(fn (Building $record): bool => ! $record->trashed() && ($record->is_active || ! $isMasterMenu)),
                DeleteAction::make()
                    ->label('Hapus')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedTrash)
                    ->tooltip('Hapus gedung/lahan')
                    ->extraAttributes(['class' => 'btn btn-sm btn-danger users-action-button', 'title' => 'Hapus gedung/lahan', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Hapus gedung/lahan'], merge: true)
                    ->visible(fn (Building $record): bool => ! $isMasterMenu && ! $record->trashed() && ! $record->is_active)
                    ->action(function (Building $record, $livewire): void {
                        DB::transaction(function () use ($record): void {
                            $record->floors()->update([
                                'is_active' => false,
                                'deleted_with_building' => true,
                                'deleted_at' => now(),
                            ]);

                            $record->delete();
                        });

                        $livewire->dispatch('inactive-buildings-updated');
                        $livewire->dispatch('deleted-buildings-updated');
                    }),
                Action::make('inactiveBadge')
                    ->label('Nonaktif')
                    ->badge()
                    ->color('gray')
                    ->disabled()
                    ->extraAttributes(['style' => 'pointer-events: none; cursor: default; opacity: 1;'])
                    ->visible(fn (Building $record): bool => $isMasterMenu && ! $record->trashed() && ! $record->is_active),
                RestoreAction::make()
                    ->label('Pulihkan')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->tooltip('Pulihkan gedung/lahan')
                    ->extraAttributes(['class' => 'btn btn-sm btn-success users-action-button', 'title' => 'Pulihkan gedung/lahan', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Pulihkan gedung/lahan'], merge: true)
                    ->visible(fn (Building $record): bool => $record->trashed() && (auth()->user()?->isSuperAdmin() ?? false))
                    ->action(function (Building $record, $livewire): void {
                        DB::transaction(function () use ($record): void {
                            $record->is_active = false;
                            $record->restore();
                            $record->floors()
                                ->onlyTrashed()
                                ->where('deleted_with_building', true)
                                ->get()
                                ->each(function ($floor): void {
                                    $floor->is_active = false;
                                    $floor->deleted_with_building = false;
                                    $floor->restore();
                                });
                        });

                        $livewire->dispatch('deleted-buildings-updated');
                    }),
                ForceDeleteAction::make()
                    ->label('Hapus permanen')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedXMark)
                    ->tooltip('Hapus permanen')
                    ->extraAttributes(['class' => 'btn btn-sm btn-danger users-action-button', 'title' => 'Hapus permanen', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Hapus permanen'], merge: true)
                    ->visible(fn (Building $record): bool => $record->trashed() && (auth()->user()?->isSuperAdmin() ?? false))
                    ->action(function (Building $record, $livewire): void {
                        DB::transaction(function () use ($record): void {
                            $record->floors()->withTrashed()->forceDelete();
                            $record->forceDelete();
                        });

                        $livewire->dispatch('deleted-buildings-updated');
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            FloorsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBuildings::route('/'),
            'create' => CreateBuilding::route('/create'),
            'restore-floors' => RestoreFloors::route('/floors/restore'),
            'view' => ViewBuilding::route('/{record}'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
