<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Tenant;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Get;
use Filament\Forms\Set;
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
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'pengguna';

    protected static ?string $pluralModelLabel = 'pengguna';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Nama')->required()->maxLength(255),
                TextInput::make('username')->label('Username')->required()->regex('/^[a-z0-9_-]+$/')->maxLength(50)->unique(ignoreRecord: true),
                TextInput::make('email')->label('Email')->email()->maxLength(255)->unique(ignoreRecord: true),
                Select::make('role')->label('Peran')->options(fn (): array => [
                    ...(['administrator' => 'Administrator', 'canteen_manager' => 'Pengelola Kantin', 'tenant' => 'Kepala Tenant', 'tenant_employee' => 'Pegawai Tenant']),
                    ...(auth()->user()?->isSuperAdmin() ? ['super_admin' => 'Super Admin'] : []),
                ])->required()->live()->afterStateUpdated(function (Set $set, ?string $state): void {
                    if (! in_array($state, ['tenant', 'tenant_employee'], true)) {
                        $set('tenant_id', null);
                    }
                }),
                Select::make('tenant_id')->label('Tenant')->options(fn (): array => Tenant::query()
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                    ->searchable()
                    ->visible(fn (Get $get): bool => in_array($get('role'), ['tenant', 'tenant_employee'], true))
                    ->required(fn (Get $get): bool => in_array($get('role'), ['tenant', 'tenant_employee'], true)),
                TextInput::make('password')->label('Password')->password()->minLength(8)->confirmed()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state)),
                TextInput::make('password_confirmation')->label('Konfirmasi password')->password()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(false),
                Toggle::make('is_active')->label('Aktif')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('username')->label('Username')->searchable()->sortable(),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('role')->label('Peran')->formatStateUsing(fn (string $state): string => ucwords(str_replace('_', ' ', $state)))->badge(),
                TextColumn::make('tenant.name')->label('Tenant')->toggleable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('role')->label('Peran')->options([
                    'super_admin' => 'Super Admin',
                    'administrator' => 'Administrator',
                    'canteen_manager' => 'Pengelola Kantin',
                    'tenant' => 'Kepala Tenant',
                    'tenant_employee' => 'Pegawai Tenant',
                ]),
                SelectFilter::make('is_active')->label('Status')->options([1 => 'Aktif', 0 => 'Nonaktif']),
            ])
            ->recordActions([
                EditAction::make()->visible(fn (User $record): bool => ! $record->is_protected && (! $record->isSuperAdmin() || auth()->user()?->isSuperAdmin())),
                Action::make('resetPassword')
                    ->label('Reset password')
                    ->icon('heroicon-o-key')
                    ->schema([
                        TextInput::make('password')->label('Password baru')->password()->minLength(8)->required()->confirmed(),
                        TextInput::make('password_confirmation')->label('Konfirmasi password')->password()->required()->dehydrated(false),
                    ])
                    ->action(fn (User $record, array $data): bool => $record->update(['password' => Hash::make($data['password'])]))
                    ->visible(fn (User $record): bool => ! $record->is_protected && (! $record->isSuperAdmin() || auth()->user()?->isSuperAdmin())),
                DeleteAction::make()->visible(fn (User $record): bool => ! $record->is_active && $record->id !== auth()->id() && ! $record->is_protected && (! $record->isSuperAdmin() || auth()->user()?->isSuperAdmin())),
                ForceDeleteAction::make()->visible(fn (User $record): bool => auth()->user()?->isSuperAdmin() && ! $record->is_protected),
                RestoreAction::make()->visible(fn (): bool => auth()->user()?->isSuperAdmin() ?? false),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->when(! auth()->user()?->isSuperAdmin(), fn (Builder $query): Builder => $query->where('role', '!=', 'super_admin'));
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateUser::route('/create'),
            'index' => ManageUsers::route('/'),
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
