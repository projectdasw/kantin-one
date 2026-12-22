<?php

namespace App\Filament\Auth;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    protected string $view = 'filament.auth.login';

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('login')
            ->label(__('Email atau Username'))
            ->required()
            ->string()
            ->autocomplete('off')
            ->autofocus()
            ->validationMessages([
                'required' => __('Masukkan Email atau Username Anda'),
            ]);
    }

    protected function getPasswordFormComponent(): Component
    {
        $forgotPasswordUrl = filament()->getRequestPasswordResetUrl();

        return TextInput::make('password')
            ->label(__('Password'))
            ->hint(filament()->hasPasswordReset() && $forgotPasswordUrl
                ? new HtmlString('<a href="'.e($forgotPasswordUrl).'">'.e(__('Lupa Password?')).'</a>')
                : null)
            ->password()
            ->revealable()
            ->autocomplete('off')
            ->required()
            ->string()
            ->validationMessages([
                'required' => __('Masukkan Password Anda'),
            ]);
    }

    protected function getRememberFormComponent(): Component
    {
        return Checkbox::make('remember')
            ->label(__('Ingat saya'))
            ->extraInputAttributes(['autocomplete' => 'off']);
    }

    protected function getAuthenticateFormAction(): Action
    {
        return parent::getAuthenticateFormAction()->label(__('Masuk'));
    }

    protected function getCredentialsFromFormData(#[\SensitiveParameter] array $data): array
    {
        $user = $this->findUserForLogin($data['login'] ?? '');

        return [
            // User IDs are UUIDs; a non-existent login must not be used as an
            // ID value because PostgreSQL rejects arbitrary strings as UUIDs.
            'id' => $user?->getAuthIdentifier(),
            'password' => $data['password'],
        ];
    }

    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        return $user instanceof User
            && $user->is_active
            && in_array($user->role, ['super_admin', 'administrator', 'canteen_manager', 'outlet_manager', 'tenant', 'tenant_employee'], true);
    }

    protected function throwFailureValidationException(): never
    {
        if (! $this->findUserForLogin($this->data['login'] ?? '')) {
            throw ValidationException::withMessages([
                'data.login' => __('Email atau username yang Anda masukkan tidak ditemukan.'),
            ]);
        }

        throw ValidationException::withMessages([
            'data.password' => __('Password Salah'),
        ]);
    }

    private function findUserForLogin(string $login): ?User
    {
        return User::query()
            ->where('is_active', true)
            ->where(function (Builder $query) use ($login): void {
                $query->where('email', $login)
                    ->orWhere('username', $login);
            })
            ->first();
    }

    public function getTitle(): string|Htmlable
    {
        return __('Masuk ke Kantin.ONE');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('Masuk ke Kantin.ONE');
    }
}
