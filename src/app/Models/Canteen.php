<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'building_id',
    'floor_id',
    'code',
    'name',
    'description',
    'is_active',
])]
class Canteen extends Model
{
    use HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class)->withTrashed();
    }

    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class)->withTrashed();
    }

    public function relocations(): HasMany
    {
        return $this->hasMany(CanteenRelocation::class)
            ->latest();
    }

    public function outlets(): HasMany
    {
        return $this->hasMany(Outlet::class);
    }

    public function tables(): HasMany
    {
        return $this->hasMany(Table::class);
    }

    public function managers(): HasMany
    {
        return $this->hasMany(User::class)
            ->where('role', 'canteen_manager');
    }
}
