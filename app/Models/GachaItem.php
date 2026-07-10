<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GachaItem extends Model
{
    protected $fillable = [
        'gacha_event_id',
        'name',
        'rarity',
        'image_url',
        'drop_rate',
    ];

    protected function casts(): array
    {
        return [
            'drop_rate' => 'decimal:2',
        ];
    }

    public function event()
    {
        return $this->belongsTo(GachaEvent::class, 'gacha_event_id');
    }

    public function logs()
    {
        return $this->hasMany(GachaLog::class);
    }
}
