<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserProvider;
use App\Services\LinkCaptainService;
use App\Services\TreasureProgressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class TikTokAuthController extends Controller
{
    public function redirect(Request $request)
    {
        $response = Socialite::driver('tiktok')
            ->scopes(['user.info.basic'])
            ->redirect();

        $session = $request->session();
        $cookieName = config('session.cookie');

        Log::info('TikTok OAuth - diagnóstico redirect', [
            'session_id_hash' => substr(
                hash('sha256', $session->getId()),
                0,
                12
            ),
            'session_driver' => config('session.driver'),
            'session_cookie_present' => $request->cookies->has($cookieName),
            'state_stored' => $session->has('state'),
            'state_type' => gettype($session->get('state')),
        ]);

        Log::info('TikTok OAuth - configuração efetiva da sessão', [
            'session_driver' => config('session.driver'),
            'session_cookie' => config('session.cookie'),
            'session_domain' => config('session.domain'),
            'session_path' => config('session.path'),
            'session_secure' => config('session.secure'),
            'session_same_site' => config('session.same_site'),
            'session_expire_on_close' => config('session.expire_on_close'),
            'session_persistent' => !is_null(config('session.driver')),
            'response_class' => get_class($response),
            'response_status' => $response->getStatusCode(),
            'response_location_present' => $response->headers->has('Location'),
            'response_set_cookie_count' => count($response->headers->getCookies()),
        ]);

        return $response;
    }

    public function callback(
        Request $request,
        LinkCaptainService $linkCaptain,
        TreasureProgressService $progressService
    ) {
        $session = $request->session();

        $storedState = $session->get('state');
        $returnedState = $request->query('state');

        $stateMatches =
            is_string($storedState) &&
            is_string($returnedState) &&
            hash_equals($storedState, $returnedState);

        $cookieName = config('session.cookie');

        $diagnostic = [
            'session_id_hash' => substr(
                hash('sha256', $session->getId()),
                0,
                12
            ),
            'session_driver' => config('session.driver'),
            'session_cookie_present' => $request->cookies->has($cookieName),
            'stored_state_present' => is_string($storedState) && $storedState !== '',
            'returned_state_present' => is_string($returnedState) && $returnedState !== '',
            'state_matches' => $stateMatches,
        ];

        Log::info('TikTok OAuth - diagnóstico callback', $diagnostic);

        try {
            $tiktokUser = Socialite::driver('tiktok')->user();
        } catch (\Throwable $e) {

            Log::error('Erro ao obter usuário TikTok', [
                'exception_class' => get_class($e),
                'exception_message' => $e->getMessage(),
                'exception_code' => $e->getCode(),
                'diagnostic' => $diagnostic,
            ]);

            return redirect('/')
                ->withErrors('Falha ao autenticar no TikTok.');
        }

        $providerUserId = $tiktokUser->getId();

        $userData = $tiktokUser->user ?? [];

        $name = $userData['display_name'] ?? 'TikTok User';

        $avatar = $userData['avatar_large_url'] ?? null;

        // TikTok não fornece e-mail.
        $email = $providerUserId . '@tiktok.local';

        /*
        |--------------------------------------------------------------------------
        | Usuário
        |--------------------------------------------------------------------------
        */

        $user = User::firstOrCreate(
            [
                'email' => $email,
            ],
            [
                'name' => $name,
                'password' => bcrypt(Str::random(32)),
            ]
        );

        $user->update([
            'name' => $name,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Provider
        |--------------------------------------------------------------------------
        */

        UserProvider::updateOrCreate(
            [
                'user_id' => $user->id,
                'provider' => 'tiktok',
            ],
            [
                'provider_user_id' => $providerUserId,
                'nickname' => $name,
                'avatar_url' => $avatar,
                'access_token' => $tiktokUser->token,
                'refresh_token' => $tiktokUser->refreshToken ?? null,
                'raw_payload' => $userData,
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Login
        |--------------------------------------------------------------------------
        */

        Auth::login($user);

        /*
        |--------------------------------------------------------------------------
        | Vincula o Capitão Anônimo
        |--------------------------------------------------------------------------
        */

        $linkCaptain->execute(
            $user,
            $progressService
        );

        /*
        |--------------------------------------------------------------------------
        | Volta para o Porto
        |--------------------------------------------------------------------------
        */

        return redirect('/porto');
    }
}
