<?php

namespace App\Services;

use App\Models\Captain;
use App\Models\CaptainWallet;
use Illuminate\Support\Facades\Auth;

class CaptainStateService
{
    public function wallet(Captain $captain): CaptainWallet
    {
        return CaptainWallet::firstOrCreate(
            ['captain_id' => $captain->id],
            [
                'coins' => 0,
                'participations' => 0,
                'relics' => 0,
            ]
        );
    }

    public function treasureState(): array
    {
        if (Auth::check()) {
            $nextTreasure = Auth::user()->next_treasure_at;

            return [
                'available' => !$nextTreasure || now()->gte($nextTreasure),
                'nextTreasure' => $nextTreasure,
                'remaining' => $nextTreasure
                    ? now()->diffForHumans(
                        $nextTreasure,
                        [
                            'parts' => 2,
                            'short' => true,
                        ]
                    )
                    : null,
            ];
        }

        return [
            'available' => true,
            'nextTreasure' => null,
            'remaining' => null,
        ];
    }
}
