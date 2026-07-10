<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GachaEvent extends Model
{
    protected $fillable = [
        'name',
        'description',
        'cost_per_pull',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cost_per_pull' => 'integer',
        ];
    }

    public function items()
    {
        return $this->hasMany(GachaItem::class);
    }

    public function logs()
    {
        return $this->hasMany(GachaLog::class);
    }

    /**
     * Sum of all item drop rates belonging to this event.
     * Must equal exactly 100.00 for the event to be playable.
     */
    public function totalDropRate(): float
    {
        return (float) $this->items()->sum('drop_rate');
    }

    public function isPlayable(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }

        // Guard against float rounding by comparing with a tiny epsilon
        return abs($this->totalDropRate() - 100.00) < 0.01;
    }
}
