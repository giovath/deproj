<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CaptainWallet extends Model
{
    protected $fillable = [
        'captain_id',
        'coins',
        'participations',
        'relics',
    ];

    public function captain(): BelongsTo
    {
        return $this->belongsTo(Captain::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(
            WalletTransaction::class,
            'captain_id',
            'captain_id'
        );
    }
}
