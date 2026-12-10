<?php

namespace App\Filament\Resources\Tables;

use App\Filament\Resources\Tables\Pages\ManageTables;
use App\Filament\Resources\Tables\Pages\CreateTable;
use App\Models\Table as Table1;
use App\Models\Order;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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

class TableResource extends Resource
{
    protected static ?string $model = Table1::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'meja';

    protected static ?string $pluralModelLabel = 'meja';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('canteen_id')->label('Kantin')->relationship('canteen', 'name')->searchable()->preload()->required(),
                Select::make('floor_id')->label('Lantai')->relationship('floor', 'name')->searchable()->preload()->required(),
                TextInput::make('table_number')->label('Nomor meja')->required()->maxLength(10),
                TextInput::make('name')->label('Nama/label meja')->required()->maxLength(100),
                TextInput::make('capacity')->label('Kapasitas')->numeric()->minValue(1)->maxValue(32767)->default(4)->required(),
                Hidden::make('qr_token')->default(fn (): string => bin2hex(random_bytes(32)))->required(),
                Toggle::make('is_active')->label('Aktif')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('table_number')->label('Nomor')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama meja')->searchable()->sortable(),
                TextColumn::make('canteen.name')->label('Kantin')->searchable(),
                TextColumn::make('floor.name')->label('Lantai')->searchable(),
                TextColumn::make('capacity')->label('Kapasitas')->sortable(),
                IconColumn::make('is_active')->label('Status')->boolean(),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('is_active')->label('Status')->options([1 => 'Aktif', 0 => 'Nonaktif']),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                ForceDeleteAction::make()->visible(fn (Table1 $record): bool => ! Order::where('table_id', $record->id)->exists()),
                RestoreAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateTable::route('/create'),
            'index' => ManageTables::route('/'),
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
