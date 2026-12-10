<?php

namespace App\Filament\Resources\Tenants;

use App\Filament\Resources\Tenants\Pages\ManageTenants;
use App\Filament\Resources\Tenants\Pages\CreateTenant;
use App\Models\Tenant;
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
use App\Models\Outlet;
use App\Models\Product;
use App\Models\TenantOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'tenant';

    protected static ?string $pluralModelLabel = 'tenant';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')->label('Kode tenant')->required()->maxLength(30)->unique(ignoreRecord: true),
                TextInput::make('name')->label('Nama tenant')->required()->maxLength(255),
                TextInput::make('phone')->label('Telepon')->tel()->maxLength(30),
                TextInput::make('email')->label('Email')->email()->maxLength(255),
                TextInput::make('location')->label('Lokasi')->maxLength(255),
                Textarea::make('description')->label('Deskripsi')->rows(3)->columnSpanFull(),
                Toggle::make('is_active')->label('Aktif')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama tenant')->searchable()->sortable(),
                TextColumn::make('phone')->label('Telepon')->toggleable(),
                TextColumn::make('email')->label('Email')->toggleable(),
                IconColumn::make('is_active')->label('Status')->boolean(),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y')->sortable(),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('is_active')->label('Status')->options([1 => 'Aktif', 0 => 'Nonaktif']),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (Tenant $record): bool => ! $record->is_active
                    && ! User::withTrashed()->where('tenant_id', $record->id)->exists()
                    && ! Outlet::withTrashed()->where('tenant_id', $record->id)->exists()),
                ForceDeleteAction::make()->visible(fn (Tenant $record): bool => auth()->user()?->isAdministrator()
                    && $record->trashed()
                    && ! User::withTrashed()->where('tenant_id', $record->id)->exists()
                    && ! Outlet::withTrashed()->where('tenant_id', $record->id)->exists()
                    && ! Product::withTrashed()->where('tenant_id', $record->id)->exists()
                    && ! TenantOrder::where('tenant_id', $record->id)->exists()),
                RestoreAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateTenant::route('/create'),
            'index' => ManageTenants::route('/'),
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
