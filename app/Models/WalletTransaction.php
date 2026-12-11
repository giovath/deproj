<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletTransaction extends Model
{
    public const TYPE_COINS = 'coins';
    public const TYPE_PARTICIPATIONS = 'participations';
    public const TYPE_RELICS = 'relics';

    public const OPERATION_CREDIT = 'credit';
    public const OPERATION_DEBIT = 'debit';

    protected $fillable = [
        'captain_id',
        'type',
        'operation',
        'amount',
        'balance_after',
        'source',
        'reference_id',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'balance_after' => 'integer',
            'reference_id' => 'integer',
        ];
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(Captain::class);
    }
}
