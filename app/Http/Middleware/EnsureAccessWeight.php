<?php
namespace App\Http\Middleware;
use Closure; use Illuminate\Http\Request;
class EnsureAccessWeight
{
    public function handle(Request $request, Closure $next, int $minimumWeight)
    {
        $user = auth()->user();
        if (!$user || $user->accessWeight() < $minimumWeight) abort(403, 'No tienes permisos para acceder a este módulo.');
        return $next($request);
    }
}
