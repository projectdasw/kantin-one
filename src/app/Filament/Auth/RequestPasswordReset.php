<?php

namespace App\Filament\Auth;

use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as BaseRequestPasswordReset;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Timebox;

class RequestPasswordReset extends BaseRequestPasswordReset
{
    #[Exposed]
    public function request(): void
    {
        try {
            $this->rateLimit(2);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return;
        }

        $data = $this->form->getState();
        $broker = Password::broker(Filament::getAuthPasswordBroker());
        $credentials = $this->getCredentialsFromFormData($data);
        $user = $broker->getUser($credentials);

        $status = app(Timebox::class)->call(function () use ($broker, $credentials, $user): string {
            if (! $user?->is_active) {
                return Password::RESET_LINK_SENT;
            }

            return $broker->sendResetLink($credentials, function (CanResetPassword $user, string $token): void {
                if (! method_exists($user, 'notify')) {
                    return;
                }

                $notification = app(ResetPasswordNotification::class, ['token' => $token]);
                $notification->url = Filament::getResetPasswordUrl($token, $user);
                $user->notify($notification);

                event(new PasswordResetLinkSent($user));
            });
        }, (int) config('auth.timebox_duration', 200_000));

        if ($status === Password::RESET_THROTTLED) {
            $status = Password::RESET_LINK_SENT;
        }

        if ($status !== Password::RESET_LINK_SENT) {
            $this->getFailureNotification($status)?->send();

            return;
        }

        $this->getSentNotification($status)?->send();
        $this->form->fill();
    }

    #[Unexposed]
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Email')
            ->email()
            ->required()
            ->autocomplete('off')
            ->autofocus()
            ->validationMessages([
                'required' => 'Masukkan alamat email Anda.',
                'email' => 'Masukkan alamat email yang valid.',
            ]);
    }
}
