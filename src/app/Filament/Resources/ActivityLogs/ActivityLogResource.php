<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Resources\ActivityLogs\Pages\ManageActivityLogs;
use App\Models\ActivityLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ActivityLogResource extends Resource
{
    protected static ?string $model = ActivityLog::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    public static function getModelLabel(): string
    {
        return __('aktivitas');
    }

    public static function getPluralModelLabel(): string
    {
        return __('aktivitas');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label(__('Waktu'))->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('user.name')->label(__('Pengguna'))->placeholder(__('Sistem'))->searchable(),
                TextColumn::make('activity')->label(__('Aktivitas'))->searchable()->badge(),
                TextColumn::make('description')->label(__('Keterangan'))->searchable()->wrap(),
                TextColumn::make('ip_address')->label('IP')->toggleable(),
            ])
            ->filters([])
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageActivityLogs::route('/'),
        ];
    }
}
