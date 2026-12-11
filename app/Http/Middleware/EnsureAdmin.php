<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        // Visitantes precisam entrar com TikTok.
        if (!$user) {
            return redirect()->route('auth.tiktok.redirect');
        }

        // Recupera a identidade TikTok vinculada à conta autenticada.
        $provider = $user->provider('tiktok');
        $providerUserId = $provider?->provider_user_id;

        // IDs autorizados são definidos na configuração do servidor.
        $adminIds = config('services.tiktok.admin_ids', []);

        if (
            !$providerUserId ||
            !is_array($adminIds) ||
            !in_array((string) $providerUserId, $adminIds, true)
        ) {
            abort(403);
        }

        return $next($request);
    }
}
