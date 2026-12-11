<?php

namespace App\Filament\Auth;

use App\Models\User;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class Login extends BaseLogin
{
    protected string $view = 'filament.auth.login';

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('login')
            ->label('Email atau Username')
            ->required()
            ->autocomplete()
            ->autofocus();
    }

    protected function getCredentialsFromFormData(#[\SensitiveParameter] array $data): array
    {
        $user = User::query()
            ->where('is_active', true)
            ->where(function (Builder $query) use ($data): void {
                $query->where('email', $data['login'])
                    ->orWhere('username', $data['login']);
            })
            ->first();

        return [
            'id' => $user?->getAuthIdentifier() ?? 'invalid-user',
            'password' => $data['password'],
        ];
    }

    public function getLayout(): string
    {
        return 'layouts.auth';
    }

    public function render(): View
    {
        return view($this->getView(), $this->getViewData())
            ->extends($this->getLayout(), [
                'livewire' => $this,
                'maxContentWidth' => $this->getMaxContentWidth(),
                ...$this->getLayoutData(),
            ]);
    }
}
