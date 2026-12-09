<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class LanguageController extends Controller
{
    /**
     * Remember the chosen language and send the user back to the page they were on.
     */
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(SetLocale::isSupported($locale), 404);

        $request->session()->put(SetLocale::SESSION_KEY, $locale);

        // One year, so the choice survives signing out on this browser.
        Cookie::queue(SetLocale::COOKIE_NAME, $locale, 60 * 24 * 365);

        return redirect()->to($this->backUrl($request));
    }

    /**
     * Only redirect back to pages on this site, never to an external referrer.
     */
    private function backUrl(Request $request): string
    {
        $previous = url()->previous();
        $root = rtrim($request->root(), '/');

        if ($previous === $root || str_starts_with($previous, $root.'/')) {
            return $previous;
        }

        return route('dashboard');
    }
}
