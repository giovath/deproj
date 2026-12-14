<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonetagAdEvent extends Model
{
    protected $fillable = [
        'ymid',
        'captain_id',
        'status',
        'reward_amount',
        'event_type',
        'reward_event_type',
        'zone_id',
        'sub_zone_id',
        'estimated_price',
        'credited_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'reward_amount' => 'integer',
            'zone_id' => 'integer',
            'sub_zone_id' => 'integer',
            'estimated_price' => 'decimal:8',
            'credited_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(Captain::class);
    }
}
