<?php

namespace App\Http\Middleware;

use App\Models\HeliosUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AccessWeight
{
    public function handle(Request $request, Closure $next, int|string $minimumWeight = 1): Response
    {
        $user = Auth::user();

        if (! $user instanceof HeliosUser) {
            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Debes iniciar sesión para acceder al sistema.',
                ]);
        }

        $user->loadMissing('cargo');

        $cargo = $user->cargo;

        $userWeight = $cargo?->peso_acceso ?? null;

        if ($userWeight === null) {
            $cargoName = mb_strtolower((string) ($cargo->nom_cargo ?? ''));

            $userWeight = match (true) {
                str_contains($cargoName, 'super') => 3,
                str_contains($cargoName, 'admin') => 2,
                str_contains($cargoName, 'comand') => 2,
                str_contains($cargoName, 'almacen') => 2,
                str_contains($cargoName, 'almacén') => 2,
                str_contains($cargoName, 'tecnico') => 2,
                str_contains($cargoName, 'técnico') => 2,
                default => 1,
            };
        }

        if ((int) $userWeight < (int) $minimumWeight) {
            abort(403, 'No tienes permisos suficientes para acceder a este módulo.');
        }

        return $next($request);
    }
}
