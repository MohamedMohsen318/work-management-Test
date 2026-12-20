<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($this->resolve($request));

        return $next($request);
    }

    private function resolve(Request $request): string
    {
        $session = $request->session()->get('locale');

        if (is_string($session) && in_array($session, Locales::SUPPORTED, true)) {
            return $session;
        }

        $user = $request->user();

        if ($user instanceof User && in_array($user->locale, Locales::SUPPORTED, true)) {
            return (string) $user->locale;
        }

        $default = (string) config('app.locale');

        return in_array($default, Locales::SUPPORTED, true) ? $default : Locales::SUPPORTED[0];
    }
}
