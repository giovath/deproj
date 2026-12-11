<?php

namespace App\Http\Controllers;

use App\Models\Expedition;
use App\Services\Games\GameCatalogService;
use App\Services\CaptainService;
use App\Services\CaptainWalletService;
use App\Services\EconomyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ExpeditionController extends Controller
{
    public function start(
        Request $request,
        $game,
        GameCatalogService $catalog,
        CaptainService $captainService,
        CaptainWalletService $walletService,
        EconomyService $economyService
    ) {
        $captain = $captainService->current();

        if (!$captain) {
            return redirect('/porto')
                ->with('error', 'Capitão não encontrado.');
        }

        $selectedGame = $catalog
            ->games()
            ->firstWhere('id', (string) $game);

        if (!$selectedGame) {
            return redirect('/jogos')
                ->with('error', 'Jogo não encontrado.');
        }

        try {
            $expedition = DB::transaction(function () use (
                $captain,
                $selectedGame,
                $walletService,
                $economyService
            ) {
                /*
                 * Bloqueia a carteira para serializar
                 * o início de expedições do mesmo capitão.
                 */
                $wallet = $walletService->getOrCreate($captain);

                $wallet = $wallet->newQuery()
                    ->whereKey($wallet->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Impede mais de uma expedição ativa por capitão.
                $existing = Expedition::query()
                    ->where('captain_id', $captain->id)
                    ->where('status', Expedition::STATUS_STARTED)
                    ->first();

                if ($existing) {
                    return $existing;
                }

                if ($wallet->participations <= 0) {
                    throw new RuntimeException(
                        'Você não possui participações disponíveis.'
                    );
                }

                $ruleSet = $economyService->activeRuleSet();

                $duration = $economyService->expeditionDuration(
                    $ruleSet
                );

                /*
                 * Cria a expedição antes do débito para que
                 * a movimentação possa referenciar seu ID.
                 * Tudo permanece na mesma transação.
                 */
                $expedition = Expedition::create([
                    'captain_id' => $captain->id,
                    'economy_rule_set_id' => $ruleSet->id,
                    'provider' => $selectedGame->provider,
                    'game_id' => $selectedGame->id,
                    'game_slug' => $selectedGame->slug,
                    'game_title' => $selectedGame->title,
                    'game_url' => $selectedGame->playUrl,
                    'status' => Expedition::STATUS_STARTED,
                    'duration_seconds' => $duration,
                    'started_at' => now(),
                    'idempotency_key' => (string) Str::uuid(),
                ]);

                $walletService->debit(
                    $captain,
                    'participations',
                    1,
                    'expedition',
                    $expedition->id,
                    'Participação consumida no início da expedição'
                );

                return $expedition;
            });
        } catch (RuntimeException $exception) {
            return redirect('/porto')
                ->with('error', $exception->getMessage());
        }

        session([
            'expedition_id' => $expedition->id,
            'participations' => $captain->wallet()->value('participations'),
            'expedition_active' => true,
            'expedition_finished' => false,
        ]);

        return redirect('/expedicao/jogar');
    }

    public function play(CaptainService $captainService)
    {
        $captain = $captainService->current();
        $expeditionId = session('expedition_id');

        if (!$captain || !$expeditionId) {
            return redirect('/porto');
        }

        $expedition = Expedition::query()
            ->where('id', $expeditionId)
            ->where('captain_id', $captain->id)
            ->where('status', Expedition::STATUS_STARTED)
            ->first();

        if (!$expedition) {
            session([
                'expedition_active' => false,
            ]);

            return redirect('/porto');
        }

        return view('expedicao-jogar', [
            'gameTitle' => $expedition->game_title,
            'gameUrl' => $expedition->game_url,
            'startedAt' => $expedition->started_at,
            'duration' => $expedition->duration_seconds,
        ]);
    }

    public function finish(
        CaptainService $captainService,
        CaptainWalletService $walletService,
        EconomyService $economyService
    ) {
        $captain = $captainService->current();
        $expeditionId = session('expedition_id');

        if (!$captain || !$expeditionId) {
            return response()->json([
                'success' => false,
                'message' => 'Nenhuma expedição ativa.',
            ]);
        }

        try {
            $result = DB::transaction(function () use (
                $captain,
                $expeditionId,
                $walletService,
                $economyService
            ) {
                // Mantém a mesma ordem de bloqueio usada no início.
                $wallet = $walletService->getOrCreate($captain);

                $wallet = $wallet->newQuery()
                    ->whereKey($wallet->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $expedition = Expedition::query()
                    ->where('id', $expeditionId)
                    ->where('captain_id', $captain->id)
                    ->lockForUpdate()
                    ->first();

                if (!$expedition) {
                    throw new RuntimeException(
                        'Expedição não encontrada.'
                    );
                }

                // Requisições repetidas não creditam a recompensa novamente.
                if ($expedition->status === Expedition::STATUS_COMPLETED) {
                    return [
                        'success' => true,
                        'relics' => $expedition->relics_awarded,
                        'elapsed' => max(
                            0,
                            $expedition->completed_at->timestamp
                                - $expedition->started_at->timestamp
                        ),
                        'duration' => $expedition->duration_seconds,
                    ];
                }

                if ($expedition->status !== Expedition::STATUS_STARTED) {
                    throw new RuntimeException(
                        'Esta expedição não pode ser finalizada.'
                    );
                }

                $elapsed = max(
                    0,
                    now()->timestamp - $expedition->started_at->timestamp
                );

                $duration = $expedition->duration_seconds;

                if ($elapsed < $duration) {
                    return [
                        'success' => false,
                        'message' => 'A expedição ainda está em andamento.',
                        'remaining' => $duration - $elapsed,
                    ];
                }

                $ruleSet = $expedition->economyRuleSet;

                if (!$ruleSet) {
                    throw new RuntimeException(
                        'As regras econômicas desta expedição não foram encontradas.'
                    );
                }

                $reward = $economyService->drawExpeditionReward(
                    $ruleSet
                );

                $relics = $reward['amount'];

                /*
                 * Credita as relíquias e registra a movimentação.
                 */
                $walletService->credit(
                    $captain,
                    'relics',
                    $relics,
                    'expedition',
                    $expedition->id,
                    'Recompensa da expedição concluída'
                );

                /*
                 * A conclusão e o crédito são confirmados juntos.
                 */
                $expedition->update([
                    'status' => Expedition::STATUS_COMPLETED,
                    'completed_at' => now(),
                    'relics_awarded' => $relics,
                    'reward_roll' => $reward['roll'],
                ]);

                return [
                    'success' => true,
                    'relics' => $relics,
                    'elapsed' => $elapsed,
                    'duration' => $duration,
                ];
            });
        } catch (RuntimeException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ]);
        }

        if ($result['success']) {
            session([
                'expedition_finished' => true,
                'expedition_active' => false,
            ]);
        }

        return response()->json($result);
    }
}
