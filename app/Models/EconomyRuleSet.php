<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EconomyRuleSet extends Model
{
    protected $fillable = [
        'version',
        'config',
        'is_active',
        'activated_at',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
            'is_active' => 'boolean',
            'activated_at' => 'datetime',
        ];
    }

    public function expeditions(): HasMany
    {
        return $this->hasMany(Expedition::class);
    }
}
