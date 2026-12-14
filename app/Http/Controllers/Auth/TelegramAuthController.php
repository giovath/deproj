<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserProvider;
use App\Services\CaptainService;
use App\Services\TelegramInitDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class TelegramAuthController extends Controller
{
    public function authenticate(
        Request $request,
        TelegramInitDataService $telegramService,
        CaptainService $captainService
    ) {
        $validated = $request->validate([
            'initData' => ['required', 'string', 'max:10000'],
        ]);

        $telegramData = $telegramService->validate(
            $validated['initData']
        );

        $telegramUser = $telegramData['user'];
        $telegramId = (string) $telegramUser['id'];

        $provider = UserProvider::with('user')
            ->where('provider', 'telegram')
            ->where('provider_user_id', $telegramId)
            ->first();

        if ($provider) {
            $user = $provider->user;

            if (!$user) {
                return response()->json([
                    'message' => 'Conta vinculada inválida.',
                ], 409);
            }

            if (Auth::check() && Auth::id() !== $user->id) {
                return response()->json([
                    'message' => 'Já existe outra conta conectada nesta sessão.',
                ], 409);
            }
        } else {
            if (Auth::check()) {
                return response()->json([
                    'message' => 'Esta identidade Telegram ainda não está vinculada à conta atual.',
                ], 409);
            }

            $name = trim(
                ($telegramUser['first_name'] ?? '') . ' ' .
                    ($telegramUser['last_name'] ?? '')
            );

            if ($name === '') {
                $name = $telegramUser['username'] ?? 'Telegram User';
            }

            try {
                $user = DB::transaction(function () use (
                    $name,
                    $telegramUser,
                    $telegramId
                ) {
                    $user = User::create([
                        'name' => $name,
                        'email' => null,
                        'password' => null,
                    ]);

                    UserProvider::create([
                        'user_id' => $user->id,
                        'provider' => 'telegram',
                        'provider_user_id' => $telegramId,
                        'nickname' => $telegramUser['username'] ?? $name,
                        'avatar_url' => $telegramUser['photo_url'] ?? null,
                        'raw_payload' => [
                            'first_name' => $telegramUser['first_name'] ?? null,
                            'last_name' => $telegramUser['last_name'] ?? null,
                            'username' => $telegramUser['username'] ?? null,
                        ],
                    ]);

                    return $user;
                });
            } catch (QueryException $exception) {
                $provider = UserProvider::with('user')
                    ->where('provider', 'telegram')
                    ->where('provider_user_id', $telegramId)
                    ->first();

                if (!$provider || !$provider->user) {
                    throw $exception;
                }

                $user = $provider->user;
            }
        }

        Auth::login($user);
        $request->session()->regenerate();

        $captainService->getOrCreate();

        return response()->json([
            'success' => true,
            'redirect' => '/porto',
        ]);
    }
}
