<?php

namespace App\Http\Controllers;

use App\Models\MonetagAdEvent;
use App\Services\CaptainService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Models\User;

use App\Services\MonetagRewardService;
use Illuminate\Http\Request;

class MonetagAdController extends Controller
{
    private const ZONE_ID = 9543211;
    private const REWARD_AMOUNT = 100;

    public function start(CaptainService $captainService): JsonResponse
    {
        $user = Auth::user();

        if (!$user instanceof User || !$user->provider('telegram')) {
            abort(403, 'Apenas usuários autenticados pelo Telegram podem assistir aos anúncios.');
        }

        $captain = $captainService->getOrCreate();

        $event = MonetagAdEvent::create([
            'ymid' => (string) Str::uuid(),
            'captain_id' => $captain->id,
            'status' => 'pending',
            'reward_amount' => self::REWARD_AMOUNT,
            'zone_id' => self::ZONE_ID,
            'expires_at' => now()->addMinutes(10),
        ]);

        return response()->json([
            'ymid' => $event->ymid,
            'zone_id' => self::ZONE_ID,
            'reward_amount' => self::REWARD_AMOUNT,
        ]);
    }


    public function postback(
        Request $request,
        MonetagRewardService $rewardService
    ): JsonResponse {
        $expectedSecret = (string) config('services.monetag.postback_secret');
        $providedSecret = (string) $request->query('secret', '');

        if (
            $expectedSecret === ''
            || $providedSecret === ''
            || !hash_equals($expectedSecret, $providedSecret)
        ) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        $payload = $request->query();
        unset($payload['secret']);

        $credited = $rewardService->processPostback($payload);

        return response()->json([
            'received' => true,
            'credited' => $credited,
        ]);
    }


    public function status(
        string $ymid,
        CaptainService $captainService
    ): JsonResponse {
        $user = Auth::user();

        if (!$user instanceof User || !$user->provider('telegram')) {
            return response()->json([
                'message' => 'Não autorizado.',
            ], 403);
        }

        $captain = $captainService->getOrCreate();

        $event = MonetagAdEvent::where('ymid', $ymid)
            ->where('captain_id', $captain->id)
            ->first();

        if (!$event) {
            return response()->json([
                'message' => 'Evento não encontrado.',
            ], 404);
        }

        return response()->json([
            'status' => $event->status,
            'rewarded' => $event->status === 'rewarded',
            'reward_amount' => $event->status === 'rewarded'
                ? $event->reward_amount
                : 0,
            'credited_at' => $event->credited_at,
        ]);
    }
}
