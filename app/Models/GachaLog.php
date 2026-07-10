<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GachaLog extends Model
{
    public $timestamps = false; // only created_at is used, set manually via default

    protected $fillable = [
        'user_id',
        'gacha_event_id',
        'gacha_item_id',
        'coins_spent',
        'coins_balance_after',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function event()
    {
        return $this->belongsTo(GachaEvent::class, 'gacha_event_id');
    }

    public function item()
    {
        return $this->belongsTo(GachaItem::class, 'gacha_item_id');
    }
}
