<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expedition extends Model
{
    public const STATUS_STARTED = 'started';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'captain_id',
        'economy_rule_set_id',
        'provider',
        'game_id',
        'game_slug',
        'game_title',
        'game_url',
        'status',
        'duration_seconds',
        'started_at',
        'completed_at',
        'relics_awarded',
        'reward_roll',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'relics_awarded' => 'integer',
            'reward_roll' => 'integer',
        ];
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(Captain::class);
    }

    public function economyRuleSet(): BelongsTo
    {
        return $this->belongsTo(EconomyRuleSet::class);
    }
}
