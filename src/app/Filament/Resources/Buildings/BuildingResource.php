<?php

namespace App\Filament\Resources\Buildings;

use App\Filament\Resources\Buildings\Pages\ManageBuildings;
use App\Filament\Resources\Buildings\Pages\CreateBuilding;
use App\Models\Building;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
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
                Toggle::make('is_active')->label('Aktif')->default(true),
                Repeater::make('floors')->label('Lantai')->relationship()->schema([
                    TextInput::make('code')->label('Kode lantai')->required()->maxLength(30),
                    TextInput::make('name')->label('Nama lantai')->required()->maxLength(255),
                    Textarea::make('description')->label('Deskripsi')->rows(2)->columnSpanFull(),
                    Toggle::make('is_active')->label('Aktif')->default(true),
                ])->columns(2)->columnSpanFull()->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama gedung/lahan')->searchable()->sortable(),
                TextColumn::make('floors_count')->counts('floors')->label('Lantai'),
                IconColumn::make('is_active')->label('Status')->boolean(),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y')->sortable(),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('is_active')->label('Status')->options([1 => 'Aktif', 0 => 'Nonaktif']),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Building $record): bool => ! $record->trashed() && ! $record->is_active)
                    ->action(function (Building $record): void {
                        DB::transaction(function () use ($record): void {
                            $record->floors()->update([
                                'is_active' => false,
                                'deleted_with_building' => true,
                                'deleted_at' => now(),
                            ]);

                            $record->delete();
                        });
                    }),
                ForceDeleteAction::make()
                    ->visible(fn (): bool => auth()->user()?->isSuperAdmin() ?? false)
                    ->action(function (Building $record): void {
                        DB::transaction(function () use ($record): void {
                            $record->floors()->withTrashed()->forceDelete();
                            $record->forceDelete();
                        });
                    }),
                RestoreAction::make()
                    ->visible(fn (): bool => auth()->user()?->isSuperAdmin() ?? false)
                    ->action(function (Building $record): void {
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
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateBuilding::route('/create'),
            'index' => ManageBuildings::route('/'),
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
