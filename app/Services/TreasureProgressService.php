<?php

namespace App\Services;

use App\Models\Captain;
use App\Models\DailyTreasureProgress;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TreasureProgressService
{
    /**
     * Retorna o progresso da jornada diária do Captain.
     *
     * Se não existir, cria.
     * Se estiver expirado ou sem expires_at,
     * inicia uma nova jornada.
     */

    public function getOrCreate(Captain $captain): DailyTreasureProgress
    {
        $progress = DailyTreasureProgress::firstOrCreate(
            ['captain_id' => $captain->id],
            [
                'mission1_completed' => false,
                'mission2_completed' => false,
                'treasure_available' => false,
                'treasure_collected' => false,
                'expires_at' => now()->endOfDay(),
            ]
        );

        if (!$progress->expires_at || now()->greaterThan($progress->expires_at)) {
            $progress->update([
                'mission1_completed' => false,
                'mission2_completed' => false,
                'treasure_available' => false,
                'treasure_collected' => false,
                'expires_at' => now()->endOfDay(),
            ]);
        }

        if (
            $progress->mission1_completed &&
            $captain->referral_completed &&
            !$progress->treasure_collected
        ) {
            $progress->update([
                'mission2_completed' => true,
                'treasure_available' => true,
            ]);
        }

        return $progress->refresh();
    }


    /**
     * Marca a missão 1 como concluída.
     *
     * Se o Captain já possui a conquista permanente
     * de indicação, conclui automaticamente a missão 2
     * e libera o baú da jornada atual.
     */
    public function completeMission1(
        Captain $captain
    ): DailyTreasureProgress {

        return DB::transaction(function () use ($captain) {

            $this->getOrCreate($captain);

            $progress = DailyTreasureProgress::where(
                'captain_id',
                $captain->id
            )
                ->lockForUpdate()
                ->firstOrFail();

            $currentCaptain = Captain::whereKey($captain->id)
                ->lockForUpdate()
                ->firstOrFail();

            $updates = [
                'mission1_completed' => true,
            ];

            if (
                $currentCaptain->referral_completed &&
                !$progress->treasure_collected
            ) {
                $updates['mission2_completed'] = true;
                $updates['treasure_available'] = true;
            }

            $progress->update($updates);

            return $progress->refresh();
        });
    }

    /**
     * Conclui a missão 2 e libera o baú.
     *
     * Exige:
     * - missão 1 concluída na jornada atual;
     * - indicação permanente já conquistada.
     *
     * A operação é idempotente e não reabre
     * um baú que já foi coletado.
     */
    public function completeMission2(
        Captain $captain
    ): DailyTreasureProgress {

        return DB::transaction(function () use ($captain) {

            $this->getOrCreate($captain);

            $progress = DailyTreasureProgress::where(
                'captain_id',
                $captain->id
            )
                ->lockForUpdate()
                ->firstOrFail();

            $currentCaptain = Captain::whereKey($captain->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$progress->mission1_completed) {
                throw new RuntimeException(
                    'A missão 1 precisa ser concluída primeiro.'
                );
            }

            if (!$currentCaptain->referral_completed) {
                throw new RuntimeException(
                    'É necessário concluir uma indicação para liberar esta missão.'
                );
            }

            if (
                $progress->treasure_collected ||
                $progress->treasure_available
            ) {
                return $progress;
            }

            $progress->update([
                'mission2_completed' => true,
                'treasure_available' => true,
            ]);

            return $progress->refresh();
        });
    }
}
