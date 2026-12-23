<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Showcase extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = ['code', 'name', 'description', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public static function generateCode(): string
    {
        do {
            $code = 'ET-'.str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (static::withTrashed()->where('code', $code)->exists());

        return $code;
    }

    public function hasRelatedRecords(): bool
    {
        return Product::withTrashed()->where('showcase_id', $this->id)->exists();
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
