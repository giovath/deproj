<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RelicRedemption extends Model
{
    public const STATUS_REQUESTED = 'requested';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'captain_id',
        'catalog_product_id',
        'product_name',
        'relics_spent',
        'status',
        'idempotency_key',
        'delivery_type',

        'recipient_name',
        'recipient_phone',
        'recipient_email',
        'contact_preference',

        'country_code',
        'postal_code',
        'region',
        'city',
        'locality',
        'address_line1',
        'address_line2',
        'delivery_instructions',

        'pix_key_type',
        'pix_key',
        'pix_paid_at',
        'pix_transaction_id',

        'shipping_carrier',
        'tracking_code',
        'tracking_url',
    ];

    protected $hidden = [
        'pix_key',
    ];

    protected function casts(): array
    {
        return [
            'relics_spent' => 'integer',
            'pix_key' => 'encrypted',
            'pix_paid_at' => 'datetime',
        ];
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(Captain::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(CatalogProduct::class, 'catalog_product_id');
    }

    public function giftCardCode(): HasOne
    {
        return $this->hasOne(GiftCardCode::class, 'relic_redemption_id');
    }
}
