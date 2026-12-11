<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Captain extends Model
{
    protected $fillable = [
        'user_id',
        'ref_code',
        'referral_completed',
        'referred_by_captain_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(
            Captain::class,
            'referred_by_captain_id'
        );
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(
            Captain::class,
            'referred_by_captain_id'
        );
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(CaptainWallet::class);
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function expeditions(): HasMany
    {
        return $this->hasMany(Expedition::class);
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(RelicRedemption::class);
    }
}
