<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GiftCardCode extends Model
{
    protected $fillable = [
        'catalog_product_id',
        'relic_redemption_id',
        'code',
        'code_hash',
        'assigned_at',
    ];

    protected $hidden = [
        'code',
        'code_hash',
    ];

    protected function casts(): array
    {
        return [
            'code' => 'encrypted',
            'assigned_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(
            CatalogProduct::class,
            'catalog_product_id'
        );
    }

    public function redemption(): BelongsTo
    {
        return $this->belongsTo(
            RelicRedemption::class,
            'relic_redemption_id'
        );
    }
}
