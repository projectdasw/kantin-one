<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'username', 'password', 'role', 'tenant_id', 'outlet_id', 'canteen_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable, softDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_protected' => 'boolean',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAdministrator(): bool
    {
        return in_array($this->role, ['super_admin', 'administrator'], true);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdministrator() || request()->routeIs('filament.admin.auth.logout');
    }

    private function ensureSuperAdmin(): void
    {
        abort_unless(
            auth()->user()?->isSuperAdmin(),
            403,
            'Hanya Super Admin yang dapat mengakses halaman ini.'
        );
    }

    public function isCanteenManager(): bool
    {
        return $this->role === 'canteen_manager';
    }

    public function isOutletManager(): bool
    {
        return $this->role === 'outlet_manager';
    }

    public function isOutletEmployee(): bool
    {
        return $this->role === 'tenant_employee';
    }

    public function isOperationalUser(): bool
    {
        return in_array($this->role, ['tenant', 'outlet_manager', 'canteen_manager', 'tenant_employee'], true);
    }

    public function isTenant(): bool
    {
        return $this->role === 'tenant';
    }

    /**
     * Tenant pemilik usaha tempat pengguna terdaftar.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Outlet/stand jualan tempat pegawai bertugas.
     */
    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    /**
     * Kantin yang dikelola oleh Manager Kantin.
     */
    public function canteen(): BelongsTo
    {
        return $this->belongsTo(Canteen::class)->withTrashed();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function tenantOrders(): HasMany
    {
        return $this->hasMany(TenantOrder::class);
    }
}
