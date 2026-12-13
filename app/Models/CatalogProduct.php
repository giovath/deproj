<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatalogProduct extends Model
{
    protected $fillable = [
        'name',
        'description',
        'image_url',
        'external_product_url',
        'delivery_type',
        'acquisition_cost',
        'shipping_cost',
        'additional_cost',
        'relic_price',
        'stock',
        'is_active',
        'sort_order',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'acquisition_cost' => 'integer',
            'shipping_cost' => 'integer',
            'additional_cost' => 'integer',
            'relic_price' => 'integer',
            'stock' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(RelicRedemption::class);
    }
}
