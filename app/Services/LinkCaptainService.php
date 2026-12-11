<?php

namespace App\Services;

use App\Models\User;
use App\Models\Captain;
use Illuminate\Support\Facades\DB;

class LinkCaptainService
{
    public function execute(
        User $user,
        TreasureProgressService $progressService
    ): void {

        if (!session()->has('captain_id')) {
            return;
        }

        $sessionCaptainId = (int) session('captain_id');

        $captainId = DB::transaction(function () use (
            $user,
            $progressService,
            $sessionCaptainId
        ) {

            $sessionCaptain = Captain::whereKey($sessionCaptainId)
                ->lockForUpdate()
                ->first();

            if (!$sessionCaptain) {
                return null;
            }

            $existingCaptain = Captain::where(
                'user_id',
                $user->id
            )
                ->lockForUpdate()
                ->first();

            /*
            |--------------------------------------------------------------------------
            | Usuário já possui um capitão
            |--------------------------------------------------------------------------
            */

            if ($existingCaptain) {

                if ($sessionCaptain->id === $existingCaptain->id) {
                    return $existingCaptain->id;
                }

                /*
                |--------------------------------------------------------------------------
                | Preserva a indicação do capitão temporário
                |--------------------------------------------------------------------------
                |
                | A indicação existente do capitão oficial tem prioridade.
                | Nunca substituímos uma indicação já registrada.
                |
                */

                if (
                    !$existingCaptain->referred_by_captain_id &&
                    $sessionCaptain->referred_by_captain_id &&
                    $sessionCaptain->referred_by_captain_id !== $existingCaptain->id
                ) {
                    $existingCaptain->update([
                        'referred_by_captain_id' =>
                        $sessionCaptain->referred_by_captain_id,
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Restaura o capitão oficial
                |--------------------------------------------------------------------------
                */

                $captainId = $existingCaptain->id;

                /*
                |--------------------------------------------------------------------------
                | Remove o capitão anônimo temporário
                |--------------------------------------------------------------------------
                */

                $sessionCaptain->delete();

                return $captainId;
            }

            /*
            |--------------------------------------------------------------------------
            | Primeiro login: vincula o capitão anônimo
            |--------------------------------------------------------------------------
            */

            $sessionCaptain->update([
                'user_id' => $user->id,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Bônus do primeiro login
            |--------------------------------------------------------------------------
            */

            if (!$user->first_treasure_bonus_claimed) {

                $user->update([
                    'next_treasure_at' => now(),
                    'first_treasure_bonus_claimed' => true,
                ]);

                $progress = $progressService->getOrCreate(
                    $sessionCaptain
                );

                $progress->update([
                    'mission1_completed' => false,
                    'mission2_completed' => false,
                    'treasure_available' => true,
                    'treasure_collected' => false,
                ]);
            }

            return $sessionCaptain->id;
        });

        if ($captainId) {
            session([
                'captain_id' => $captainId,
            ]);
        }
    }
}
