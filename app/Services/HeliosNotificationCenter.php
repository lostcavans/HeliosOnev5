<?php

namespace App\Services;

use App\Models\AiPrediction;
use App\Models\HeliosNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HeliosNotificationCenter
{
    /**
     * Reglas funcionales:
     *
     * 1. Avisos registrados por administradores:
     *    - Todos los usuarios los ven.
     *
     * 2. Notificaciones de mantenimiento:
     *    - Solo las ve el usuario/técnico designado.
     *    - Super_ADM ve todo.
     *
     * 3. Predicciones críticas de IA:
     *    - Las ven cargos con peso_acceso = 1.
     *    - Super_ADM ve todo.
     *    - Solo se muestra la última predicción crítica por usuario.
     *    - Si la predicción tiene más de 24 horas, no se muestra.
     *    - Debe mostrar el usuario afectado.
     *    - Al hacer clic, redirige al monitoreo de salud filtrado por usuario.
     */
    public function visibleFor(?object $user, int $limit = 8): Collection
    {
        if (! $user) {
            return collect();
        }

        $items = collect();

        $items = $items
            ->merge($this->registeredNotices($limit))
            ->merge($this->maintenanceNotifications($user, $limit))
            ->merge($this->criticalAiPredictions($user, $limit));

        return $items
            ->sortByDesc(fn ($item) => (string) ($item->created_at ?? $item->date_create ?? $item->fecha ?? ''))
            ->take($limit)
            ->values();
    }

    public function unreadCountFor(?object $user): int
    {
        return $this->visibleFor($user, 99)->count();
    }

    private function registeredNotices(int $limit): Collection
    {
        if (! class_exists(HeliosNotification::class) || ! Schema::hasTable('notification')) {
            return collect();
        }

        try {
            $query = HeliosNotification::query();

            if (Schema::hasColumn('notification', 'status_not')) {
                $query->where('status_not', 1);
            }

            if (Schema::hasColumn('notification', 'date_end')) {
                $query->where(function ($sub) {
                    $sub->whereNull('date_end')
                        ->orWhereDate('date_end', '>=', now()->toDateString());
                });
            }

            if (Schema::hasColumn('notification', 'date_create')) {
                $query->orderByDesc('date_create');
            }

            return $query
                ->limit($limit)
                ->get()
                ->map(function ($notice) {
                    return (object) [
                        'kind' => 'notice',
                        'icon' => '📢',
                        'title' => 'Aviso del sistema',
                        'message' => $notice->msg ?? $notice->mensaje ?? $notice->titulo ?? 'Aviso registrado',
                        'detail' => 'Aviso administrativo',
                        'created_at' => $notice->date_create ?? $notice->created_at ?? now(),
                        'url' => route('notifications.index'),
                        'raw' => $notice,
                    ];
                });
        } catch (\Throwable) {
            return collect();
        }
    }

    private function maintenanceNotifications(object $user, int $limit): Collection
    {
        if (! Schema::hasTable('mantenimientos')) {
            return collect();
        }

        try {
            $isSuperAdmin = $this->isSuperAdmin($user);
            $userId = (int) ($user->id_user ?? 0);

            $query = DB::table('mantenimientos as m');

            if (Schema::hasTable('almacen') && Schema::hasColumn('mantenimientos', 'id_item')) {
                $query->leftJoin('almacen as a', 'a.id_item', '=', 'm.id_item');
            }

            $select = ['m.*'];

            if (Schema::hasTable('almacen')) {
                $select[] = 'a.nombre as equipo_nombre';
            }

            $query->select($select);

            if (! $isSuperAdmin) {
                $query->where(function ($sub) use ($userId) {
                    foreach (['id_tecnico', 'id_user', 'id_responsable', 'tecnico_id'] as $column) {
                        if (Schema::hasColumn('mantenimientos', $column)) {
                            $sub->orWhere('m.' . $column, $userId);
                        }
                    }
                });
            }

            if (Schema::hasColumn('mantenimientos', 'estado')) {
                $query->whereNotIn('m.estado', ['finalizado', 'cancelado', 'cerrado']);
            }

            if (Schema::hasColumn('mantenimientos', 'fecha_programada')) {
                $query->orderBy('m.fecha_programada');
            }

            return $query
                ->limit($limit)
                ->get()
                ->map(function ($maintenance) {
                    $date = $maintenance->fecha_programada
                        ?? $maintenance->created_at
                        ?? $maintenance->fecha
                        ?? now();

                    return (object) [
                        'kind' => 'maintenance',
                        'icon' => '🔧',
                        'title' => 'Mantenimiento asignado',
                        'message' => 'Mantenimiento pendiente: ' . ($maintenance->equipo_nombre ?? ('Equipo #' . ($maintenance->id_item ?? '-'))),
                        'detail' => 'Fecha: ' . $date,
                        'created_at' => $date,
                        'url' => route('maintenance.index'),
                        'raw' => $maintenance,
                    ];
                });
        } catch (\Throwable) {
            return collect();
        }
    }

    private function criticalAiPredictions(object $user, int $limit): Collection
    {
        if (! class_exists(AiPrediction::class) || ! Schema::hasTable('ai_predictions')) {
            return collect();
        }

        if (! $this->isSuperAdmin($user) && (int) $this->accessWeight($user) !== 1) {
            return collect();
        }

        try {
            $criticalCodes = config('helios.critical_prediction_codes', [2, 3, 4]);

            $query = AiPrediction::query()
                ->whereIn('predicted_code', $criticalCodes);

            /*
             * Si la tabla tiene created_at, solo considerar últimas 24h.
             * Si no existiera, usa sensor_ts si existe.
             */
            if (Schema::hasColumn('ai_predictions', 'created_at')) {
                $query->where('created_at', '>=', now()->subHours(24));
            } elseif (Schema::hasColumn('ai_predictions', 'sensor_ts')) {
                $query->where('sensor_ts', '>=', now()->subHours(24));
            }

            if (Schema::hasColumn('ai_predictions', 'created_at')) {
                $query->orderByDesc('created_at');
            } elseif (Schema::hasColumn('ai_predictions', 'sensor_ts')) {
                $query->orderByDesc('sensor_ts');
            }

            /*
             * Tomamos varias filas recientes y agrupamos por usuario en colección.
             * Así garantizamos compatibilidad con MariaDB/MySQL sin depender de window functions.
             */
            $recentPredictions = $query
                ->limit(300)
                ->get();

            $latestByUser = $recentPredictions
                ->filter(fn ($prediction) => ! empty($prediction->id_user))
                ->groupBy(fn ($prediction) => (int) $prediction->id_user)
                ->map(function ($items) {
                    return $items->sortByDesc(function ($prediction) {
                        return (string) ($prediction->created_at ?? $prediction->sensor_ts ?? '');
                    })->first();
                })
                ->values();

            return $latestByUser
                ->take($limit)
                ->map(function ($prediction) {
                    $userId = (int) ($prediction->id_user ?? 0);
                    $affectedUser = $this->findUserSummary($userId);

                    $seconds = $prediction->horizon_sec ?? null;
                    $timeText = $seconds
                        ? 'Riesgo previsto en aprox. ' . $seconds . ' segundos'
                        : 'Riesgo crítico detectado por IA';

                    $userName = $affectedUser['name'] ?: ('Usuario #' . $userId);
                    $ci = $affectedUser['ci'] ? ' · CI ' . $affectedUser['ci'] : '';

                    return (object) [
                        'kind' => 'ai_critical',
                        'icon' => '⚠️',
                        'title' => 'Alerta crítica IA',
                        'message' => $userName . ': ' . ($prediction->predicted_name ?? 'Estado crítico detectado'),
                        'detail' => $timeText . $ci,
                        'created_at' => $prediction->created_at ?? $prediction->sensor_ts ?? now(),
                        'url' => $this->healthUrlForUser($userId),
                        'user_id' => $userId,
                        'user_name' => $userName,
                        'user_ci' => $affectedUser['ci'],
                        'raw' => $prediction,
                    ];
                })
                ->values();
        } catch (\Throwable) {
            return collect();
        }
    }

    private function findUserSummary(int $userId): array
    {
        if ($userId <= 0 || ! Schema::hasTable('user')) {
            return [
                'name' => null,
                'ci' => null,
            ];
        }

        try {
            $user = DB::table('user')
                ->where('id_user', $userId)
                ->first();

            if (! $user) {
                return [
                    'name' => null,
                    'ci' => null,
                ];
            }

            return [
                'name' => trim(($user->nom_user ?? '') . ' ' . ($user->apel_user ?? '')),
                'ci' => $user->CI_user ?? null,
            ];
        } catch (\Throwable) {
            return [
                'name' => null,
                'ci' => null,
            ];
        }
    }

    private function healthUrlForUser(int $userId): string
    {
        if (route_exists_safe('health.index')) {
            return route('health.index', [
                'user_id' => $userId,
                'data_type' => 'ai_predictions',
                'focus' => 'ai_critical',
            ]);
        }

        return url('/monitoreo-salud?user_id=' . $userId . '&data_type=ai_predictions&focus=ai_critical');
    }

    private function accessWeight(object $user): int
    {
        try {
            if (isset($user->cargo) && $user->cargo) {
                return (int) ($user->cargo->peso_acceso ?? 1);
            }

            if (! empty($user->id_cargo) && Schema::hasTable('cargo')) {
                return (int) DB::table('cargo')
                    ->where('id_cargo', (int) $user->id_cargo)
                    ->value('peso_acceso');
            }
        } catch (\Throwable) {
            return 1;
        }

        return 1;
    }

    private function isSuperAdmin(object $user): bool
    {
        try {
            $cargoName = '';

            if (isset($user->cargo) && $user->cargo) {
                $cargoName = (string) ($user->cargo->nom_cargo ?? '');
            } elseif (! empty($user->id_cargo) && Schema::hasTable('cargo')) {
                $cargoName = (string) DB::table('cargo')
                    ->where('id_cargo', (int) $user->id_cargo)
                    ->value('nom_cargo');
            }

            return $this->accessWeight($user) === 3
                || str_contains(mb_strtolower($cargoName), 'super');
        } catch (\Throwable) {
            return false;
        }
    }
}

/*
 * Helper local seguro para evitar erro caso a função global não exista.
 */
if (! function_exists(__NAMESPACE__ . '\route_exists_safe')) {
    function route_exists_safe(string $name): bool
    {
        try {
            return \Illuminate\Support\Facades\Route::has($name);
        } catch (\Throwable) {
            return false;
        }
    }
}
