<?php

namespace App\Http\Middleware;

use App\Core\KTBootstrap;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the language the user picked (Arabic or English) to the request.
 *
 * The choice is kept in the session and in a long-lived cookie, so it
 * survives signing out and back in on the same browser. The layout
 * direction (RTL for Arabic) follows the language.
 */
class SetLocale
{
    public const SESSION_KEY = 'locale';

    public const COOKIE_NAME = 'locale';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = static::resolve($request);

        App::setLocale($locale);
        Carbon::setLocale(config("app.available_locales.$locale.carbon", $locale));
        KTBootstrap::initThemeDirection(static::direction($locale));

        return $next($request);
    }

    /**
     * Pick the locale for this request: session first, then cookie, then the app default.
     */
    public static function resolve(Request $request): string
    {
        $candidates = [
            $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null,
            $request->cookie(self::COOKIE_NAME),
            config('app.locale'),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && static::isSupported($candidate)) {
                return $candidate;
            }
        }

        return config('app.fallback_locale', 'en');
    }

    public static function isSupported(string $locale): bool
    {
        return array_key_exists($locale, config('app.available_locales', []));
    }

    public static function direction(string $locale): string
    {
        return config("app.available_locales.$locale.dir", 'ltr');
    }
}
