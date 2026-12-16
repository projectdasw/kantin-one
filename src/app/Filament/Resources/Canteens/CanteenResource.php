<?php

namespace App\Filament\Resources\Canteens;

use App\Filament\Resources\Canteens\Pages\CreateCanteen;
use App\Filament\Resources\Canteens\Pages\ManageCanteens;
use App\Models\Building;
use App\Models\Canteen;
use App\Models\CanteenRelocation;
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
use Filament\Forms\Components\Toggle;
use Filament\Forms\Get;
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
                TextInput::make('code')->label('Kode kantin')->required()->maxLength(30)->unique(ignoreRecord: true),
                TextInput::make('name')->label('Nama kantin')->required()->maxLength(255),
                Select::make('building_id')->label('Gedung/lahan')->options(fn (): array => Building::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())->searchable()->required()
                    ->disabled(fn (string $operation): bool => $operation === 'edit')->dehydrated(),
                Select::make('floor_id')->label('Lantai')->options(fn (Get $get): array => Floor::query()
                    ->where('building_id', $get('building_id'))
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())->searchable()->required()->disabled(fn (string $operation): bool => $operation === 'edit')->dehydrated(),
                Textarea::make('description')->label('Deskripsi')->rows(3)->columnSpanFull(),
                Toggle::make('is_active')->label('Aktif')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        $filters = [
            SelectFilter::make('building_id')
                ->label('Gedung/Lahan')
                ->relationship('building', 'name'),
        ];

        $showingDeletedRecords = $table->getLivewire() instanceof ManageCanteens
            && $table->getLivewire()->isShowingDeletedRecords();

        if (! $showingDeletedRecords) {
            $filters[] = SelectFilter::make('is_active')->label('Status')->options([1 => 'Aktif', 0 => 'Nonaktif']);
        }

        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama kantin')->searchable()->sortable(),
                TextColumn::make('building.name')->label('Gedung/lahan')->searchable()->sortable(),
                TextColumn::make('floor.name')->label('Lantai')->searchable(),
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
                        $data['building_name'] = $record->building?->name ?? '—';
                        $data['floor_name'] = $record->floor?->name ?? '—';

                        return $data;
                    }),
                EditAction::make()
                    ->label('Edit')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->tooltip('Edit kantin')
                    ->extraAttributes(['class' => 'btn btn-sm btn-warning users-action-button', 'title' => 'Edit kantin', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Edit kantin'], merge: true)
                    ->visible(fn (Canteen $record): bool => ! $record->trashed() && $record->is_active),
                Action::make('relocate')
                    ->label('Relokasi')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedMapPin)
                    ->tooltip('Relokasi kantin')
                    ->extraAttributes(['class' => 'btn btn-sm btn-secondary users-action-button', 'title' => 'Relokasi kantin', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Relokasi kantin'], merge: true)
                    ->schema([
                        Select::make('building_id')->label('Gedung tujuan')->options(fn (): array => Building::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())->searchable()->required(),
                        Select::make('floor_id')->label('Lantai tujuan')->options(fn (Get $get): array => Floor::query()
                            ->where('building_id', $get('building_id'))
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())->searchable()->required(),
                    ])
                    ->action(function (Canteen $record, array $data): void {
                        $oldBuilding = Building::withTrashed()->find($record->building_id);
                        $oldFloor = Floor::withTrashed()->find($record->floor_id);
                        $newBuilding = Building::query()->where('is_active', true)->findOrFail($data['building_id']);
                        $newFloor = Floor::query()
                            ->where('building_id', $newBuilding->id)
                            ->where('is_active', true)
                            ->findOrFail($data['floor_id']);

                        DB::transaction(function () use ($record, $oldBuilding, $oldFloor, $newBuilding, $newFloor): void {
                            CanteenRelocation::create([
                                'canteen_id' => $record->id,
                                'canteen_code' => $record->code,
                                'canteen_name' => $record->name,
                                'old_building_id' => $oldBuilding?->id,
                                'old_building_name' => $oldBuilding?->name,
                                'old_floor_id' => $oldFloor?->id,
                                'old_floor_name' => $oldFloor?->name,
                                'new_building_id' => $newBuilding->id,
                                'new_building_name' => $newBuilding->name,
                                'new_floor_id' => $newFloor->id,
                                'new_floor_name' => $newFloor->name,
                                'relocated_by' => auth()->id(),
                                'relocated_by_name' => auth()->user()?->name ?? 'Sistem',
                            ]);

                            $record->update([
                                'building_id' => $newBuilding->id,
                                'floor_id' => $newFloor->id,
                            ]);
                        });
                    })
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
                    ->visible(fn (Canteen $record): bool => ! $record->trashed()),
                DeleteAction::make()
                    ->label('Hapus')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedTrash)
                    ->tooltip('Hapus kantin')
                    ->extraAttributes(['class' => 'btn btn-sm btn-danger users-action-button', 'title' => 'Hapus kantin', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Hapus kantin'], merge: true)
                    ->visible(fn (Canteen $record): bool => ! $record->trashed() && ! $record->is_active),
                RestoreAction::make()
                    ->label('Pulihkan')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->tooltip('Pulihkan kantin')
                    ->extraAttributes(['class' => 'btn btn-sm btn-success users-action-button', 'title' => 'Pulihkan kantin', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Pulihkan kantin'], merge: true)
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
                    ->visible(fn (Canteen $record): bool => $record->trashed() && (auth()->user()?->isSuperAdmin() ?? false) && ! DB::table('tables')->where('canteen_id', $record->id)->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateCanteen::route('/create'),
            'index' => ManageCanteens::route('/'),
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
