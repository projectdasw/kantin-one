<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Resources\Users\Pages\ResetPasswordUsers;
use App\Models\Canteen;
use App\Models\Outlet;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ActivityLogger;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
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
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function getModelLabel(): string
    {
        return __('pengguna');
    }

    public static function getPluralModelLabel(): string
    {
        return __('pengguna');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('Nama'))
                    ->required()
                    ->maxLength(255)
                    ->validationMessages([
                        'required' => __('Nama wajib diisi.'),
                        'max' => __('Nama maksimal 255 karakter.'),
                    ]),
                TextInput::make('username')
                    ->label(__('Username'))
                    ->required()
                    ->regex('/^[a-z0-9_-]+$/')
                    ->maxLength(50)
                    ->unique(ignoreRecord: true)
                    ->validationMessages([
                        'required' => __('Username wajib diisi.'),
                        'regex' => __('Username hanya boleh berisi huruf kecil, angka, garis bawah, dan tanda hubung.'),
                        'max' => __('Username maksimal 50 karakter.'),
                        'unique' => __('Username sudah digunakan.'),
                    ]),
                TextInput::make('email')
                    ->label(__('Email'))
                    ->nullable()
                    ->email()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->validationMessages([
                        'email' => __('Masukkan alamat email yang valid.'),
                        'max' => __('Email maksimal 255 karakter.'),
                        'unique' => __('Email sudah digunakan.'),
                    ]),
                Select::make('role')
                    ->label(__('Peran'))
                    ->options(fn (): array => self::roleOptions())
                    ->rules([Rule::in(array_keys(self::roleOptions()))])
                    ->required()
                    ->validationMessages([
                        'required' => __('Peran wajib dipilih.'),
                        'in' => __('Peran yang dipilih tidak valid.'),
                    ])
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set): void {
                        $role = $get('role');
                        if ($role === 'canteen_manager') {
                            $set('tenant_id', null);
                            $set('outlet_id', null);
                        } elseif (! in_array($role, ['tenant', 'outlet_manager', 'tenant_employee'], true)) {
                            $set('tenant_id', null);
                            $set('outlet_id', null);
                            $set('canteen_id', null);
                        } elseif ($role === 'tenant') {
                            $set('outlet_id', null);
                            $set('canteen_id', null);
                        } else {
                            $set('canteen_id', null);
                        }
                    }),
                Select::make('canteen_id')
                    ->label(__('Kantin Penugasan'))
                    ->options(fn (): array => Canteen::query()
                        ->with(['building', 'floor'])
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(function (Canteen $canteen): array {
                            $meta = collect([$canteen->building?->name, $canteen->floor?->name])
                                ->filter()
                                ->implode(' · ');

                            return [
                                $canteen->id => $meta !== ''
                                    ? "{$canteen->name} ({$meta})"
                                    : $canteen->name,
                            ];
                        })
                        ->all())
                    ->searchable()
                    ->visible(fn (Get $get): bool => $get('role') === 'canteen_manager')
                    ->required(fn (Get $get): bool => $get('role') === 'canteen_manager')
                    ->rules(function (Get $get): array {
                        if ($get('role') !== 'canteen_manager') {
                            return ['nullable'];
                        }

                        return [
                            'required',
                            'uuid',
                            Rule::exists('canteens', 'id')
                                ->where('is_active', true)
                                ->whereNull('deleted_at'),
                        ];
                    })
                    ->validationMessages([
                        'required' => __('Kantin wajib dipilih untuk Manager Kantin.'),
                        'uuid' => __('Kantin yang dipilih tidak valid.'),
                        'exists' => __('Kantin tidak ditemukan atau sudah tidak aktif.'),
                    ]),
                Select::make('tenant_id')
                    ->label(__('Tenant'))
                    ->options(fn (): array => Tenant::query()
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('outlet_id', null))
                    ->visible(fn (Get $get): bool => in_array($get('role'), ['tenant', 'outlet_manager', 'tenant_employee'], true))
                    ->required(fn (Get $get): bool => in_array($get('role'), ['tenant', 'outlet_manager', 'tenant_employee'], true))
                    ->rules(function (Get $get, ?User $record): array {
                        if (! in_array($get('role'), ['tenant', 'outlet_manager', 'tenant_employee'], true)) {
                            return ['nullable'];
                        }

                        $rules = [
                            'required',
                            'uuid',
                            Rule::exists('tenants', 'id')
                                ->where('is_active', true)
                                ->whereNull('deleted_at'),
                        ];

                        if ($get('role') === 'tenant') {
                            $uniqueRule = Rule::unique('users', 'tenant_id')
                                ->where(fn ($query) => $query
                                    ->where('role', 'tenant')
                                    ->whereNull('deleted_at'));

                            if ($record) {
                                $uniqueRule->ignore($record->getKey());
                            }

                            $rules[] = $uniqueRule;
                        }

                        return $rules;
                    })
                    ->validationMessages([
                        'required' => __('Tenant wajib dipilih untuk peran ini.'),
                        'uuid' => __('Tenant yang dipilih tidak valid.'),
                        'exists' => __('Tenant tidak ditemukan atau sudah tidak aktif.'),
                        'unique' => __('Tenant ini sudah memiliki akun kepala tenant.'),
                    ]),
                Select::make('outlet_id')
                    ->label(__('Outlet / Stand'))
                    ->options(fn (Get $get): array => $get('tenant_id')
                        ? Outlet::query()
                            ->where('tenant_id', $get('tenant_id'))
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all()
                        : [])
                    ->searchable()
                    ->visible(fn (Get $get): bool => in_array($get('role'), ['outlet_manager', 'tenant_employee'], true))
                    ->required(fn (Get $get): bool => in_array($get('role'), ['outlet_manager', 'tenant_employee'], true))
                    ->rules(function (Get $get): array {
                        if (! in_array($get('role'), ['outlet_manager', 'tenant_employee'], true)) {
                            return ['nullable'];
                        }

                        return [
                            'required',
                            'uuid',
                            Rule::exists('outlets', 'id')
                                ->where('tenant_id', $get('tenant_id'))
                                ->where('is_active', true)
                                ->whereNull('deleted_at'),
                        ];
                    })
                    ->validationMessages([
                        'required' => __('Outlet wajib dipilih untuk peran ini.'),
                        'uuid' => __('Outlet yang dipilih tidak valid.'),
                        'exists' => __('Outlet tidak ditemukan, tidak aktif, atau bukan milik tenant ini.'),
                    ]),
                TextInput::make('password')
                    ->label(__('Password'))
                    ->password()
                    ->revealable()
                    ->rules([PasswordRule::min(8)->mixedCase()->numbers()->symbols()])
                    ->helperText(__('Minimal 8 karakter, dengan huruf besar, huruf kecil, angka, dan simbol.'))
                    ->confirmed()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->validationMessages([
                        'required' => __('Password wajib diisi.'),
                        'confirmed' => __('Konfirmasi password tidak sama.'),
                    ])
                    ->dehydrated(fn (?string $state): bool => filled($state)),
                TextInput::make('password_confirmation')
                    ->label(__('Konfirmasi password'))
                    ->password()
                    ->revealable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->validationMessages([
                        'required' => __('Konfirmasi password wajib diisi.'),
                    ])
                    ->dehydrated(false),
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function roleOptions(): array
    {
        $roles = [
            'administrator' => __('Administrator'),
            'canteen_manager' => __('Manager Kantin'),
            'tenant' => __('Kepala Tenant'),
            'outlet_manager' => __('Kepala Operasional Outlet'),
            'tenant_employee' => __('Pegawai Outlet'),
        ];

        if (auth()->user()?->isSuperAdmin()) {
            $roles = ['super_admin' => __('Super Admin'), ...$roles];
        }

        return $roles;
    }

    public static function table(Table $table): Table
    {
        $filters = [
            SelectFilter::make('role')->label(__('Peran'))->options(fn (): array => self::roleOptions()),
        ];

        $showingDeletedAccounts = $table->getLivewire() instanceof ManageUsers
            && $table->getLivewire()->isShowingDeletedAccounts();

        if (! $showingDeletedAccounts) {
            $filters[] = SelectFilter::make('is_active')->label(__('Status'))->options([1 => __('Aktif'), 0 => __('Nonaktif')]);
        }

        return $table
            ->columns([
                TextColumn::make('name')->label(__('Nama'))->searchable()->sortable(),
                TextColumn::make('username')->label(__('Username'))->searchable()->sortable(),
                TextColumn::make('email')->label(__('Email'))->searchable(),
                TextColumn::make('role')
                    ->label(__('Peran'))
                    ->formatStateUsing(fn (string $state): string => self::formatRole($state))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'super_admin', 'administrator' => 'primary',
                        'canteen_manager' => 'success',
                        'outlet_manager' => 'info',
                        'tenant' => 'success',
                        'tenant_employee' => 'warning',
                        default => 'gray',
                    })
                    ->extraAttributes(['class' => 'users-role-badge']),
                TextColumn::make('canteen.name')->label(__('Kantin'))->toggleable(),
                TextColumn::make('tenant.name')->label(__('Tenant'))->toggleable(),
                TextColumn::make('outlet.name')->label(__('Outlet'))->toggleable(),
                IconColumn::make('is_active')->label(__('Aktif'))->boolean(),
                TextColumn::make('deleted_at')->label(__('Dihapus'))->dateTime('d M Y H:i')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters($filters)
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->filtersFormWidth('lg')
            ->deferFilters(false)
            ->recordActions([
                ViewAction::make()
                    ->label(__('Detail'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedEye)
                    ->tooltip(__('Lihat detail pengguna'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-outline-primary users-action-button', 'title' => __('Lihat detail pengguna'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Lihat detail pengguna')], merge: true)
                    ->authorize('view')
                    ->schema([
                        Section::make()
                            ->schema([
                                Text::make(fn (User $record): string => self::avatarInitials($record->name))
                                    ->extraAttributes(['class' => 'users-detail-avatar']),
                                Text::make(fn (User $record): string => $record->name)
                                    ->extraAttributes(['class' => 'users-detail-name']),
                                Text::make(fn (User $record): string => '@'.$record->username)
                                    ->extraAttributes(['class' => 'users-detail-username']),
                            ])
                            ->extraAttributes(['class' => 'users-detail-profile'])
                            ->columns(1),
                        Section::make(__('Informasi akun'))
                            ->schema([
                                TextInput::make('name')->label(__('Nama lengkap'))->readOnly(),
                                TextInput::make('username')->label(__('Username'))->readOnly(),
                                TextInput::make('email')->label(__('Email'))->readOnly(),
                                TextInput::make('role')
                                    ->label(__('Peran'))
                                    ->formatStateUsing(fn (?string $state): string => self::formatRole($state))
                                    ->readOnly(),
                                TextInput::make('tenant_name')->label(__('Tenant'))->readOnly(),
                                TextInput::make('outlet_name')->label(__('Outlet'))->readOnly(),
                                TextInput::make('is_active')
                                    ->label(__('Status akun'))
                                    ->formatStateUsing(fn (?bool $state): string => $state ? __('Aktif') : __('Nonaktif'))
                                    ->readOnly(),
                                TextInput::make('is_protected')
                                    ->label(__('Perlindungan akun'))
                                    ->formatStateUsing(fn (?bool $state): string => $state ? __('Dilindungi') : __('Standar'))
                                    ->readOnly(),
                            ])
                            ->columns(2),
                        Section::make(__('Riwayat'))
                            ->schema([
                                TextInput::make('created_at')->label(__('Dibuat'))->formatStateUsing(fn ($state): string => filled($state) ? Carbon::parse($state)->format('d M Y H:i') : '—')->readOnly(),
                                TextInput::make('updated_at')->label(__('Terakhir diperbarui'))->formatStateUsing(fn ($state): string => filled($state) ? Carbon::parse($state)->format('d M Y H:i') : '—')->readOnly(),
                                TextInput::make('deleted_at')->label(__('Dihapus'))->formatStateUsing(fn ($state): string => filled($state) ? Carbon::parse($state)->format('d M Y H:i') : '—')->readOnly(),
                            ])
                            ->columns(2),
                    ])
                    ->mutateRecordDataUsing(function (array $data, User $record): array {
                        $data['tenant_name'] = $record->tenant?->name ?? '—';
                        $data['outlet_name'] = $record->outlet?->name ?? '—';

                        return $data;
                    }),
                EditAction::make()
                    ->label(__('Edit'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->tooltip(__('Edit pengguna'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-warning users-action-button', 'title' => __('Edit pengguna'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Edit pengguna')], merge: true)
                    ->authorize('update')
                    ->visible(fn (User $record): bool => ! $record->trashed() && $record->is_active && ! $record->is_protected)
                    ->before(function (EditAction $action, User $record, array $data): void {
                        $nextRole = $data['role'] ?? $record->role;
                        $nextIsActive = $data['is_active'] ?? $record->is_active;

                        if ($record->is(auth()->user()) && $record->is_active && ! $nextIsActive) {
                            Notification::make()
                                ->title(__('Anda tidak dapat menonaktifkan akun sendiri.'))
                                ->danger()
                                ->send();

                            $action->halt();

                            return;
                        }

                        if (self::wouldRemoveLastActiveAdministrator($record, $nextRole, $nextIsActive)) {
                            Notification::make()
                                ->title(__('Administrator aktif terakhir tidak dapat dinonaktifkan atau berganti peran.'))
                                ->danger()
                                ->send();

                            $action->halt();
                        }
                    })
                    ->after(function (User $record, array $data): void {
                        $trackedAttributes = ['name', 'username', 'email', 'role', 'tenant_id', 'outlet_id', 'is_active'];
                        $changedAttributes = array_intersect_key(
                            $record->getChanges(),
                            array_flip($trackedAttributes),
                        );

                        if ($changedAttributes !== []) {
                            app(ActivityLogger::class)->log(
                                activity: 'user.updated',
                                description: 'Administrator berhasil memperbarui akun pengguna dari Filament.',
                                subject: $record,
                                properties: ['new' => $changedAttributes],
                            );
                        }

                        if (filled($data['password'] ?? null)) {
                            app(ActivityLogger::class)->log(
                                activity: 'user.password_reset',
                                description: 'Administrator berhasil mengubah password melalui Filament.',
                                subject: $record,
                            );
                        }
                    }),
                Action::make('resetPassword')
                    ->label(__('Reset password'))
                    ->iconButton()
                    ->tooltip(__('Reset password'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-secondary users-action-button', 'title' => __('Reset password'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Reset password')], merge: true)
                    ->icon(Heroicon::OutlinedKey)
                    ->authorize('update')
                    ->successNotificationTitle(__('Password berhasil direset.'))
                    ->schema([
                        TextInput::make('password')->label(__('Password baru'))->password()->minLength(8)->required()->confirmed(),
                        TextInput::make('password_confirmation')->label(__('Konfirmasi password'))->password()->required()->dehydrated(false),
                    ])
                    ->action(function (User $record, array $data): void {
                        $record->update(['password' => $data['password']]);

                        app(ActivityLogger::class)->log(
                            activity: 'user.password_reset',
                            description: 'Administrator berhasil mereset password akun melalui Filament.',
                            subject: $record,
                        );
                    })
                    ->visible(fn (User $record): bool => ! $record->trashed() && ! $record->is_protected),
                Action::make('toggleStatus')
                    ->label(fn (User $record): string => $record->is_active ? __('Nonaktifkan') : __('Aktifkan'))
                    ->iconButton()
                    ->tooltip(fn (User $record): string => $record->is_active ? __('Nonaktifkan akun') : __('Aktifkan akun'))
                    ->extraAttributes(fn (User $record): array => [
                        'class' => 'btn btn-sm '.($record->is_active ? 'btn-danger' : 'btn-success').' users-action-button',
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => $record->is_active ? __('Nonaktifkan akun') : __('Aktifkan akun'),
                        'title' => $record->is_active ? __('Nonaktifkan akun') : __('Aktifkan akun'),
                    ], merge: true)
                    ->icon(fn (User $record): Heroicon => $record->is_active ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
                    ->color(fn (User $record): string => $record->is_active ? 'danger' : 'success')
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->successNotificationTitle(fn (User $record): string => $record->is_active
                        ? __('Akun berhasil diaktifkan kembali.')
                        : __('Akun berhasil dinonaktifkan.'))
                    ->action(function (Action $action, User $record): void {
                        $actor = auth()->user();

                        if (! $actor instanceof User || $actor->is($record)) {
                            $action->halt();

                            return;
                        }

                        if (
                            ! $actor->isSuperAdmin() &&
                            self::wouldRemoveLastActiveAdministrator($record, $record->role, false)
                        ) {
                            Notification::make()
                                ->title(__('Administrator aktif terakhir tidak dapat dinonaktifkan.'))
                                ->danger()
                                ->send();

                            $action->halt();

                            return;
                        }

                        $oldStatus = $record->is_active;
                        $record->is_active = ! $oldStatus;
                        $record->save();

                        app(ActivityLogger::class)->log(
                            activity: 'user.status_changed',
                            description: 'Administrator berhasil mengubah status akun pengguna dari Filament.',
                            subject: $record,
                            properties: [
                                'old' => ['is_active' => $oldStatus],
                                'new' => ['is_active' => $record->is_active],
                            ],
                        );
                    })
                    ->visible(fn (User $record): bool => ! $record->trashed()
                        && ! $record->is_protected
                        && $record->id !== auth()->id()),
                DeleteAction::make()
                    ->label(__('Hapus'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedTrash)
                    ->tooltip(__('Hapus pengguna'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-danger users-action-button', 'title' => __('Hapus pengguna'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Hapus pengguna')], merge: true)
                    ->authorize('delete')
                    ->visible(fn (User $record): bool => ! $record->trashed()
                        && ! $record->is_active
                        && ! $record->is_protected
                        && $record->id !== auth()->id())
                    ->after(function (User $record): void {
                        app(ActivityLogger::class)->log(
                            activity: 'user.deleted',
                            description: 'Administrator berhasil menghapus akun pengguna dari Filament.',
                            subject: $record,
                            properties: ['deleted' => $record->only(['name', 'username', 'email', 'role', 'tenant_id', 'is_active'])],
                        );
                    }),
                RestoreAction::make()
                    ->label(__('Pulihkan'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->tooltip(__('Pulihkan pengguna'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-success users-action-button', 'title' => __('Pulihkan pengguna'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Pulihkan pengguna')], merge: true)
                    ->authorize('restore')
                    ->visible(fn (User $record): bool => $record->trashed() && ! $record->is_protected)
                    ->before(function (RestoreAction $action, User $record): void {
                        if (
                            $record->role === 'tenant' &&
                            User::query()
                                ->where('role', 'tenant')
                                ->where('tenant_id', $record->tenant_id)
                                ->exists()
                        ) {
                            Notification::make()
                                ->title(__('Tenant ini sudah memiliki Kepala Tenant aktif.'))
                                ->body(__('Ubah atau nonaktifkan akun Kepala Tenant yang ada sebelum memulihkan akun ini.'))
                                ->danger()
                                ->send();

                            $action->halt();
                        }
                    })
                    ->after(fn (User $record) => app(ActivityLogger::class)->log(
                        activity: 'user.restored',
                        description: 'Administrator berhasil memulihkan akun pengguna dari Filament.',
                        subject: $record,
                    )),
                ForceDeleteAction::make()
                    ->label(__('Hapus permanen'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedXMark)
                    ->tooltip(__('Hapus permanen'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-danger users-action-button', 'title' => __('Hapus permanen'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Hapus permanen')], merge: true)
                    ->authorize('forceDelete')
                    ->visible(fn (User $record): bool => $record->trashed() && ! $record->is_protected)
                    ->after(fn (User $record) => app(ActivityLogger::class)->log(
                        activity: 'user.force_deleted',
                        description: 'Administrator berhasil menghapus akun pengguna secara permanen dari Filament.',
                        subject: $record,
                        properties: ['deleted' => $record->only(['name', 'username', 'email', 'role', 'tenant_id', 'is_active'])],
                    )),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->when(! auth()->user()?->isSuperAdmin(), fn (Builder $query): Builder => $query->where('role', '!=', 'super_admin'));

        return $query;
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateUser::route('/create'),
            'index' => ManageUsers::route('/'),
            'reset-password' => ResetPasswordUsers::route('/reset-password'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function formatRole(?string $state): string
    {
        return match ($state) {
            'super_admin' => __('Super Admin'),
            'administrator' => __('Administrator'),
            'canteen_manager' => __('Manager Kantin'),
            'outlet_manager' => __('Kepala Operasional Outlet'),
            'tenant' => __('Kepala Tenant'),
            'tenant_employee' => __('Pegawai Outlet'),
            null, '' => '—',
            default => ucwords(str_replace('_', ' ', $state)),
        };
    }

    private static function wouldRemoveLastActiveAdministrator(User $record, string $nextRole, bool $nextIsActive): bool
    {
        return $record->is_active
            && $record->role === 'administrator'
            && ($nextRole !== 'administrator' || ! $nextIsActive)
            && User::query()
                ->where('role', 'administrator')
                ->where('is_active', true)
                ->count() <= 1;
    }

    private static function avatarInitials(string $name): string
    {
        return collect(explode(' ', trim($name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    }
}
