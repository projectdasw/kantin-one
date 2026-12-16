<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\ActivityLogger;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password as PasswordRule;

class ResetPasswordUsers extends Page
{
    protected static string $resource = UserResource::class;

    protected static ?string $title = 'Reset Password';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);

        $this->form->fill();
    }

    public function hydrate(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Select::make('user_id')
                    ->label('Nama / Username Pengguna')
                    ->options(fn (): array => $this->eligibleUsers()
                        ->orderBy('name')
                        ->get(['id', 'name', 'username', 'role'])
                        ->mapWithKeys(fn (User $user): array => [
                            $user->id => "{$user->name} (@{$user->username}) — ".ucwords(str_replace('_', ' ', $user->role)),
                        ])
                        ->all())
                    ->searchable()
                    ->required()
                    ->validationMessages([
                        'required' => 'Silakan pilih akun pengguna terlebih dahulu.',
                        'exists' => 'Akun yang dipilih tidak tersedia.',
                    ]),
                TextInput::make('password')
                    ->label('Password Baru')
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->rules([PasswordRule::min(8)->mixedCase()->numbers()->symbols()])
                    ->helperText('Minimal 8 karakter, dengan huruf besar, huruf kecil, angka, dan simbol.')
                    ->required()
                    ->same('password_confirmation')
                    ->validationMessages([
                        'required' => 'Password baru wajib diisi.',
                        'same' => 'Konfirmasi password tidak sama.',
                    ]),
                TextInput::make('password_confirmation')
                    ->label('Konfirmasi Password Baru')
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->required()
                    ->validationMessages([
                        'required' => 'Konfirmasi password wajib diisi.',
                    ])
                    ->dehydrated(false),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('resetPassword')
                    ->footer([
                        Actions::make([
                            Action::make('resetPassword')
                                ->label('Reset Password')
                                ->icon(Heroicon::OutlinedKey)
                                ->submit('resetPassword'),
                            Action::make('cancel')
                                ->label('Batal')
                                ->color('gray')
                                ->url(UserResource::getUrl('index', ['menu' => 'master'])),
                        ])
                            ->alignment('end')
                            ->key('reset-password-actions'),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali ke Master Akun')
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(UserResource::getUrl('index', ['menu' => 'master'])),
        ];
    }

    public function resetPassword(): void
    {
        $data = $this->form->getState();
        $user = $this->eligibleUsers()->findOrFail($data['user_id']);

        $user->update(['password' => $data['password']]);

        app(ActivityLogger::class)->log(
            activity: 'user.password_reset',
            description: 'Administrator berhasil mereset password akun melalui halaman Reset Password Filament.',
            subject: $user,
        );

        Notification::make()
            ->title('Password pengguna berhasil diperbarui.')
            ->success()
            ->send();

        $this->form->fill([
            'user_id' => $user->id,
            'password' => null,
            'password_confirmation' => null,
        ]);
    }

    private function eligibleUsers(): Builder
    {
        return User::query()
            ->where('is_protected', false)
            ->when(
                ! auth()->user()?->isSuperAdmin(),
                fn (Builder $query): Builder => $query->where('role', '!=', 'super_admin'),
            );
    }
}
