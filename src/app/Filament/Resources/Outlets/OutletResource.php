<?php

namespace App\Filament\Resources\Outlets;

use App\Filament\Resources\Outlets\Pages\ManageOutlets;
use App\Filament\Resources\Outlets\Pages\CreateOutlet;
use App\Models\Outlet;
use BackedEnum;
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
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class OutletResource extends Resource
{
    protected static ?string $model = Outlet::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'outlet';

    protected static ?string $pluralModelLabel = 'outlet';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')->label('Kode outlet')->required()->maxLength(30)->unique(ignoreRecord: true),
                Select::make('tenant_id')->label('Tenant')->relationship('tenant', 'name')->searchable()->preload()->required(),
                TextInput::make('name')->label('Nama outlet')->required()->maxLength(255),
                TextInput::make('location')->label('Lokasi')->maxLength(255),
                TextInput::make('phone')->label('Telepon')->tel()->maxLength(30),
                TextInput::make('email')->label('Email')->email()->maxLength(255),
                Textarea::make('description')->label('Deskripsi')->rows(3)->columnSpanFull(),
                Toggle::make('is_active')->label('Aktif')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama outlet')->searchable()->sortable(),
                TextColumn::make('tenant.name')->label('Tenant')->searchable()->sortable(),
                TextColumn::make('location')->label('Lokasi')->toggleable(),
                IconColumn::make('is_active')->label('Status')->boolean(),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y')->sortable(),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('is_active')->label('Status')->options([1 => 'Aktif', 0 => 'Nonaktif']),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                ForceDeleteAction::make(),
                RestoreAction::make()->action(function (Outlet $record): void {
                    $record->is_active = false;
                    $record->restore();
                }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateOutlet::route('/create'),
            'index' => ManageOutlets::route('/'),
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
