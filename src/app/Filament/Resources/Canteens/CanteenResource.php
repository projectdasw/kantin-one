<?php

namespace App\Filament\Resources\Canteens;

use App\Filament\Resources\Canteens\Pages\CreateCanteen;
use App\Filament\Resources\Canteens\Pages\ManageCanteens;
use App\Filament\Resources\Canteens\Pages\RelocateCanteen;
use App\Models\Building;
use App\Models\Canteen;
use App\Models\Floor;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
use Illuminate\Validation\Rule;

class CanteenResource extends Resource
{
    protected static ?string $model = Canteen::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'kantin';

    protected static ?string $pluralModelLabel = 'kantin';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Kode kantin')
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->maxLength(30)
                    ->unique(ignoreRecord: true)
                    ->disabled(fn (string $operation): bool => $operation === 'edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                TextInput::make('name')
                    ->label('Nama kantin')
                    ->required()
                    ->maxLength(255),
                Select::make('building_id')
                    ->label('Gedung/lahan')
                    ->options(fn (): array => Building::query()
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->live()
                    ->afterStateUpdated(fn (Set $set): mixed => $set('floor_id', null))
                    ->hiddenOn('edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                Select::make('floor_id')
                    ->label('Lantai')
                    ->options(fn (Get $get): array => filled($get('building_id'))
                        ? Floor::query()
                            ->where('building_id', $get('building_id'))
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all()
                        : [])
                    ->searchable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->rules(fn (Get $get, string $operation): array => $operation === 'create'
                        ? [
                            Rule::exists('floors', 'id')
                                ->where('building_id', $get('building_id'))
                                ->where('is_active', true)
                                ->whereNull('deleted_at'),
                        ]
                        : [])
                    ->disabled(fn (Get $get): bool => blank($get('building_id')))
                    ->hiddenOn('edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                Textarea::make('description')
                    ->label('Deskripsi')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $livewire = $table->getLivewire();
        $showingDeletedRecords = $livewire instanceof ManageCanteens
            && $livewire->isShowingDeletedRecords();
        $showingInactiveRecords = $livewire instanceof ManageCanteens
            && $livewire->isShowingInactiveRecords();
        $isMasterMenu = ! $showingDeletedRecords && ! $showingInactiveRecords;

        $filters = [
            SelectFilter::make('building_id')
                ->label('Gedung/Lahan')
                ->relationship('building', 'name')
                ->searchable(),
        ];

        if ($isMasterMenu) {
            $filters[] = SelectFilter::make('is_active')
                ->label('Status')
                ->options([1 => 'Aktif', 0 => 'Nonaktif']);
        }

        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama kantin')->searchable()->sortable(),
                TextColumn::make('building.name')
                    ->label('Gedung/lahan')
                    ->placeholder('—')
                    ->description(function (Canteen $record): ?string {
                        if (! $record->building) {
                            return null;
                        }

                        if ($record->building->trashed()) {
                            return 'Tidak dapat digunakan (terhapus)';
                        }

                        if (! $record->building->is_active) {
                            return 'Nonaktif';
                        }

                        return null;
                    })
                    ->searchable()
                    ->sortable(),
                TextColumn::make('floor.name')
                    ->label('Lantai')
                    ->placeholder('—')
                    ->description(function (Canteen $record): ?string {
                        if (! $record->floor) {
                            return null;
                        }

                        if ($record->floor->trashed()) {
                            return 'Tidak dapat digunakan (terhapus)';
                        }

                        if (! $record->floor->is_active) {
                            return 'Nonaktif';
                        }

                        return null;
                    })
                    ->searchable(),
                TextColumn::make('description')
                    ->label('Deskripsi')
                    ->placeholder('—')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y')->sortable(),
                TextColumn::make('deleted_at')->label('Dihapus')->dateTime('d M Y H:i')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters($filters)
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->filtersFormWidth('lg')
            ->deferFilters(false)
            ->recordActions([
                ViewAction::make()
                    ->label('Detail')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedEye)
                    ->tooltip('Lihat detail kantin')
                    ->extraAttributes(['class' => 'btn btn-sm btn-outline-primary users-action-button', 'title' => 'Lihat detail kantin', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Lihat detail kantin'], merge: true)
                    ->visible(fn (Canteen $record): bool => ! $showingInactiveRecords && ! $showingDeletedRecords && ! $record->trashed() && $record->is_active)
                    ->schema([
                        Section::make('Informasi kantin')
                            ->schema([
                                TextInput::make('code')->label('Kode kantin')->readOnly(),
                                TextInput::make('name')->label('Nama kantin')->readOnly(),
                                TextInput::make('building_name')->label('Gedung/lahan')->readOnly(),
                                TextInput::make('floor_name')->label('Lantai')->readOnly(),
                                TextInput::make('is_active')
                                    ->label('Status')
                                    ->formatStateUsing(fn (?bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                                    ->readOnly(),
                                Textarea::make('description')->label('Deskripsi')->rows(3)->columnSpanFull()->readOnly(),
                            ])
                            ->columns(2),
                        Section::make('Riwayat')
                            ->schema([
                                TextInput::make('created_at')->label('Dibuat')->formatStateUsing(fn ($state): string => filled($state) ? Carbon::parse($state)->format('d M Y H:i') : '—')->readOnly(),
                                TextInput::make('updated_at')->label('Terakhir diperbarui')->formatStateUsing(fn ($state): string => filled($state) ? Carbon::parse($state)->format('d M Y H:i') : '—')->readOnly(),
                                TextInput::make('deleted_at')->label('Dihapus')->formatStateUsing(fn ($state): string => filled($state) ? Carbon::parse($state)->format('d M Y H:i') : '—')->readOnly(),
                            ])
                            ->columns(2),
                    ])
                    ->mutateRecordDataUsing(function (array $data, Canteen $record): array {
                        $building = $record->building;
                        $floor = $record->floor;

                        $buildingLabel = $building?->name ?? '—';
                        if ($building?->trashed()) {
                            $buildingLabel .= ' (terhapus)';
                        } elseif ($building && ! $building->is_active) {
                            $buildingLabel .= ' (nonaktif)';
                        }

                        $floorLabel = $floor?->name ?? '—';
                        if ($floor?->trashed()) {
                            $floorLabel .= ' (terhapus)';
                        } elseif ($floor && ! $floor->is_active) {
                            $floorLabel .= ' (nonaktif)';
                        }

                        $data['building_name'] = $buildingLabel;
                        $data['floor_name'] = $floorLabel;

                        return $data;
                    }),
                EditAction::make()
                    ->label('Edit')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->tooltip('Edit kantin')
                    ->extraAttributes(['class' => 'btn btn-sm btn-warning users-action-button', 'title' => 'Edit kantin', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Edit kantin'], merge: true)
                    ->visible(fn (Canteen $record): bool => ! $record->trashed() && $record->is_active),
                Action::make('toggleStatus')
                    ->label(fn (Canteen $record): string => $record->is_active ? 'Nonaktifkan' : 'Aktifkan')
                    ->iconButton()
                    ->tooltip(fn (Canteen $record): string => $record->is_active ? 'Nonaktifkan kantin' : 'Aktifkan kantin')
                    ->extraAttributes(fn (Canteen $record): array => [
                        'class' => 'btn btn-sm '.($record->is_active ? 'btn-danger' : 'btn-success').' users-action-button',
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => $record->is_active ? 'Nonaktifkan kantin' : 'Aktifkan kantin',
                        'title' => $record->is_active ? 'Nonaktifkan kantin' : 'Aktifkan kantin',
                    ], merge: true)
                    ->icon(fn (Canteen $record): Heroicon => $record->is_active ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
                    ->color(fn (Canteen $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->successNotificationTitle(fn (Canteen $record): string => $record->is_active
                        ? 'Kantin berhasil diaktifkan kembali.'
                        : 'Kantin berhasil dinonaktifkan.')
                    ->action(function (Canteen $record): void {
                        $record->update(['is_active' => ! $record->is_active]);
                    })
                    ->visible(fn (Canteen $record): bool => ! $record->trashed() && ($record->is_active || ! $isMasterMenu)),
                DeleteAction::make()
                    ->label('Hapus')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedTrash)
                    ->tooltip('Hapus kantin')
                    ->extraAttributes(['class' => 'btn btn-sm btn-danger users-action-button', 'title' => 'Hapus kantin', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Hapus kantin'], merge: true)
                    ->successNotificationTitle('Kantin berhasil dihapus dan dipindahkan ke pemulihan.')
                    ->visible(fn (Canteen $record): bool => ! $isMasterMenu && ! $record->trashed() && ! $record->is_active),
                Action::make('inactiveBadge')
                    ->label('Nonaktif')
                    ->badge()
                    ->color('gray')
                    ->disabled()
                    ->extraAttributes(['style' => 'pointer-events: none; cursor: default; opacity: 1;'])
                    ->visible(fn (Canteen $record): bool => $isMasterMenu && ! $record->trashed() && ! $record->is_active),
                RestoreAction::make()
                    ->label('Pulihkan')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->tooltip('Pulihkan kantin')
                    ->extraAttributes(['class' => 'btn btn-sm btn-success users-action-button', 'title' => 'Pulihkan kantin', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Pulihkan kantin'], merge: true)
                    ->successNotificationTitle('Kantin berhasil dipulihkan dalam status nonaktif.')
                    ->visible(fn (Canteen $record): bool => $record->trashed() && (auth()->user()?->isSuperAdmin() ?? false))
                    ->action(function (Canteen $record): void {
                        $record->is_active = false;
                        $record->restore();
                    }),
                ForceDeleteAction::make()
                    ->label('Hapus permanen')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedXMark)
                    ->tooltip('Hapus permanen')
                    ->extraAttributes(['class' => 'btn btn-sm btn-danger users-action-button', 'title' => 'Hapus permanen', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Hapus permanen'], merge: true)
                    ->visible(fn (Canteen $record): bool => $record->trashed() && (auth()->user()?->isSuperAdmin() ?? false) && ! DB::table('tables')->where('canteen_id', $record->id)->exists())
                    ->action(function (Canteen $record): void {
                        if (DB::table('tables')->where('canteen_id', $record->id)->exists()) {
                            Notification::make()
                                ->title('Gagal menghapus permanen')
                                ->body('Kantin masih digunakan oleh meja. Relokasi atau lepaskan keterkaitan meja terlebih dahulu.')
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->forceDelete();

                        Notification::make()
                            ->title('Kantin berhasil dihapus permanen.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateCanteen::route('/create'),
            'index' => ManageCanteens::route('/'),
            'relocation' => RelocateCanteen::route('/relocation'),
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
