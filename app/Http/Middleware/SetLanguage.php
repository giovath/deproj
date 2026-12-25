<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;

class SetLanguage
{
    public function handle($request, Closure $next)
    {
        $language = substr(
            $request->getPreferredLanguage(['pt_BR', 'es']),
            0,
            2
        );

        if ($language === 'es') {
            App::setLocale('es');
        } else {
            App::setLocale('pt_BR');
        }

        $response = $next($request);

        if ($request->is('auth/tiktok/redirect')) {
            $cookies = $response->headers->getCookies();

            $sessionCookieName = config('session.cookie');

            $sessionCookieFound = false;

            foreach ($cookies as $cookie) {
                if ($cookie->getName() === $sessionCookieName) {
                    $sessionCookieFound = true;
                    break;
                }
            }

            Log::info('TikTok OAuth - diagnóstico após web middleware', [
                'response_class' => get_class($response),
                'response_status' => $response->getStatusCode(),
                'location_present' => $response->headers->has('Location'),
                'set_cookie_count' => count($cookies),
                'session_cookie_found' => $sessionCookieFound,
                'session_cookie_name' => $sessionCookieName,
            ]);
        }

        return $response;
    }
}
