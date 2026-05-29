<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IdleTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $timeoutMinutes = (int) env('HELIOS_IDLE_TIMEOUT_MINUTES', 30);
        $timeoutSeconds = $timeoutMinutes * 60;

        $lastActivity = session('helios_last_activity');

        if ($lastActivity && (time() - (int) $lastActivity) > $timeoutSeconds) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Tu sesión fue cerrada por inactividad.',
                ]);
        }

        session(['helios_last_activity' => time()]);

        return $next($request);
    }
}