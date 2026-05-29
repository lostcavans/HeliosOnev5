<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateHelios
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Debes iniciar sesión para acceder al sistema.',
                ]);
        }

        $user = Auth::user();

        if (! $user || (int) ($user->status_user ?? 0) !== 1) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Usuario inactivo o no autorizado.',
                ]);
        }

        return $next($request);
    }
}