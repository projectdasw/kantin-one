<?php

namespace App\Http\Responses;

use App\Services\ActivityLogger;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Illuminate\Http\RedirectResponse;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): RedirectResponse
    {
        $user = $request->user();

        $route = match ($user->role) {
            'super_admin', 'administrator' => 'filament.admin.pages.dashboard',
            'tenant' => 'dashboard.tenant',
            'canteen_manager' => 'dashboard.canteen_manager',
            'outlet_manager' => 'dashboard.outlet_manager',
            'tenant_employee' => 'dashboard.employee',

            default => abort(403, 'Role akun belum memiliki dashboard.'),
        };

        app(ActivityLogger::class)->log(
            activity: 'auth.login',
            description: 'Pengguna berhasil login ke sistem.',
            subject: $user
        );

        return redirect()->intended(route($route, absolute: false));
    }
}
