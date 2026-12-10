<?php

namespace App\Filament\Resources\Canteens;

use App\Filament\Resources\Canteens\Pages\ManageCanteens;
use App\Filament\Resources\Canteens\Pages\CreateCanteen;
use App\Models\Building;
use App\Models\Canteen;
use App\Models\CanteenRelocation;
use App\Models\Floor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Facades\DB;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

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
                Select::make('floor_id')->label('Lantai')->options(fn (\Filament\Forms\Get $get): array => Floor::query()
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
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama kantin')->searchable()->sortable(),
                TextColumn::make('building.name')->label('Gedung/lahan')->searchable(),
                TextColumn::make('floor.name')->label('Lantai')->searchable(),
                IconColumn::make('is_active')->label('Status')->boolean(),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y')->sortable(),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('is_active')->label('Status')->options([1 => 'Aktif', 0 => 'Nonaktif']),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('relocate')
                    ->label('Relokasi')
                    ->icon('heroicon-o-map-pin')
                    ->schema([
                        Select::make('building_id')->label('Gedung tujuan')->options(fn (): array => Building::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())->searchable()->required(),
                        Select::make('floor_id')->label('Lantai tujuan')->options(fn (\Filament\Forms\Get $get): array => Floor::query()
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
                DeleteAction::make()->visible(fn (Canteen $record): bool => ! $record->trashed() && ! $record->is_active),
                ForceDeleteAction::make()
                    ->visible(fn (Canteen $record): bool => (auth()->user()?->isSuperAdmin() ?? false) && ! DB::table('tables')->where('canteen_id', $record->id)->exists()),
                RestoreAction::make()
                    ->visible(fn (): bool => auth()->user()?->isSuperAdmin() ?? false)
                    ->action(function (Canteen $record): void {
                        $record->is_active = false;
                        $record->restore();
                    }),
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
