<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesClosing extends Model
{
    use HasUuids;

    protected $fillable = [
        'outlet_id',
        'closing_date',
        'completed_orders',
        'pending_orders',
        'total_sales',
        'closed_by',
        'closed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'closing_date' => 'date',
            'completed_orders' => 'integer',
            'pending_orders' => 'integer',
            'total_sales' => 'decimal:2',
            'closed_at' => 'datetime',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class)->withTrashed();
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by')->withTrashed();
    }
}
