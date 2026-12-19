<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['code', 'name', 'description', 'phone', 'email', 'location', 'is_active'])]

class Tenant extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public static function generateCode(): string
    {
        do {
            $code = 'TN-'.str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (static::withTrashed()->where('code', $code)->exists());

        return $code;
    }

    public function hasRelatedRecords(): bool
    {
        return User::withTrashed()->where('tenant_id', $this->id)->exists()
            || Outlet::withTrashed()->where('tenant_id', $this->id)->exists();
    }

    /**
     * Seluruh pengguna yang terhubung dengan tenant.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Kepala Tenant / pemilik usaha.
     */
    public function head(): HasOne
    {
        return $this->hasOne(User::class)
            ->where('role', 'tenant');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(User::class)
            ->where('role', 'tenant_employee');
    }

    public function outlets(): HasMany
    {
        return $this->hasMany(Outlet::class);
    }

    public function products(): HasManyThrough
    {
        return $this->hasManyThrough(Product::class, Outlet::class);
    }

    public function tenantOrders(): HasManyThrough
    {
        return $this->hasManyThrough(TenantOrder::class, Outlet::class);
    }
}
