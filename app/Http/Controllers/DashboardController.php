<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $activeMissions = $this->activeMissions();
        $closedMissions = $this->closedMissions();
        $freeGroups = $this->freeGroups();
        $alerts = $this->criticalHealthAlertsToday();
        $mapData = $this->operationalMapData();

        return view('dashboard.index', [
            'activeMissions' => $activeMissions,
            'closedMissions' => $closedMissions,
            'freeGroups' => $freeGroups,
            'alerts' => $alerts,
            'alertsDate' => now()->format('d/m/Y'),
            'dashboardMapMissions' => $mapData['missions'],
            'dashboardMapStats' => $mapData['stats'],
            'mapMonthLabel' => now()->format('m/Y'),
        ]);
    }

    public function criticalAlerts(): JsonResponse
    {
        $alerts = $this->criticalHealthAlertsToday();

        return response()->json([
            'ok' => true,
            'date' => now()->toDateString(),
            'total' => $alerts->count(),
            'alerts' => $alerts->map(function ($alert) {
                return [
                    'id_pred' => $alert->id_pred ?? null,
                    'id_user' => $alert->id_user ?? null,
                    'user_name' => $alert->user_name ?? ('Usuario #' . ($alert->id_user ?? '-')),
                    'predicted_name' => $alert->predicted_name ?? 'Crítico',
                    'predicted_code' => $alert->predicted_code ?? null,
                    'probability' => $alert->probability ?? null,
                    'created_at' => $alert->created_at ?? null,
                    'sensor_ts' => $alert->sensor_ts ?? null,
                    'group_name' => $alert->group_name ?? null,
                    'mission_name' => $alert->mission_name ?? null,
                ];
            })->values(),
        ]);
    }

    private function activeMissions()
    {
        return DB::table('mision as m')
            ->leftJoin('grupo as g', 'g.id_grupo', '=', 'm.id_grupo')
            ->select([
                'm.*',
                'g.nom_grup as grupo_nombre',
            ])
            ->where('m.stat_mis', 1)
            ->orderByDesc('m.fec_mis')
            ->limit(10)
            ->get()
            ->map(function ($mission) {
                $mission->grupo = (object) [
                    'nom_grup' => $mission->grupo_nombre,
                ];

                return $mission;
            });
    }

    private function closedMissions()
    {
        return DB::table('mision as m')
            ->leftJoin('grupo as g', 'g.id_grupo', '=', 'm.id_grupo')
            ->select([
                'm.*',
                'g.nom_grup as grupo_nombre',
            ])
            ->where('m.stat_mis', 0)
            ->orderByDesc(DB::raw('COALESCE(m.fin_mis, m.fec_mis)'))
            ->limit(10)
            ->get()
            ->map(function ($mission) {
                $mission->grupo = (object) [
                    'nom_grup' => $mission->grupo_nombre,
                ];

                return $mission;
            });
    }

    private function freeGroups()
    {
        $activeGroupIds = DB::table('mision')
            ->where('stat_mis', 1)
            ->whereNotNull('id_grupo')
            ->pluck('id_grupo')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        return DB::table('grupo')
            ->where('stat_grupo', 1)
            ->when(! empty($activeGroupIds), function ($query) use ($activeGroupIds) {
                $query->whereNotIn('id_grupo', $activeGroupIds);
            })
            ->orderBy('nom_grup')
            ->get();
    }

    private function operationalMapData(): array
    {
        /*
         * El mapa NO depende de las tablas resumidas del dashboard.
         * Consulta propia:
         * - Todas las activas con ubicación.
         * - Todas las misiones del mes con ubicación.
         * Esto evita que el mapa quede sin puntos por límites de 10 registros.
         */
        $monthStart = now()->startOfMonth()->toDateTimeString();
        $monthEnd = now()->endOfMonth()->toDateTimeString();

        $baseQuery = DB::table('mision as m')
            ->leftJoin('grupo as g', 'g.id_grupo', '=', 'm.id_grupo')
            ->select([
                'm.id_mis',
                'm.cod_mis',
                'm.nom_mis',
                'm.des_mis',
                'm.nivel_mis',
                'm.tipo_mis',
                'm.ubicacion_lat',
                'm.ubicacion_lng',
                'm.id_grupo',
                'm.fec_mis',
                'm.stat_mis',
                'm.fin_mis',
                'g.nom_grup as grupo_nombre',
            ])
            ->whereIn('m.stat_mis', [0, 1])
            ->where(function ($query) use ($monthStart, $monthEnd) {
                $query->where('m.stat_mis', 1)
                    ->orWhereBetween('m.fec_mis', [$monthStart, $monthEnd]);
            });

        $rows = $baseQuery
            ->orderByDesc('m.stat_mis')
            ->orderByDesc('m.fec_mis')
            ->get();

        $withLocation = $rows->filter(function ($mission) {
            return $this->validCoordinate($mission->ubicacion_lat)
                && $this->validCoordinate($mission->ubicacion_lng);
        })->values();

        $missions = $withLocation->map(function ($mission) use ($monthStart, $monthEnd) {
            $status = (int) ($mission->stat_mis ?? 0);
            $date = (string) ($mission->fec_mis ?? '');

            return [
                'id' => (int) $mission->id_mis,
                'code' => (string) ($mission->cod_mis ?? ''),
                'name' => (string) ($mission->nom_mis ?? ''),
                'description' => (string) ($mission->des_mis ?? ''),
                'type' => (string) ($mission->tipo_mis ?? ''),
                'level' => (string) ($mission->nivel_mis ?? ''),
                'group' => (string) ($mission->grupo_nombre ?? ''),
                'status' => $status,
                'status_label' => $status === 1 ? 'En curso' : 'Concluida',
                'lat' => (float) $mission->ubicacion_lat,
                'lng' => (float) $mission->ubicacion_lng,
                'started_at' => $date,
                'closed_at' => (string) ($mission->fin_mis ?? ''),
                'in_current_month' => $date >= $monthStart && $date <= $monthEnd,
            ];
        })->values();

        return [
            'missions' => $missions,
            'stats' => [
                'total_loaded' => $rows->count(),
                'with_location' => $withLocation->count(),
                'without_location' => $rows->count() - $withLocation->count(),
                'active_with_location' => $missions->where('status', 1)->count(),
                'month_with_location' => $missions->where('in_current_month', true)->count(),
                'closed_month_with_location' => $missions
                    ->where('status', 0)
                    ->where('in_current_month', true)
                    ->count(),
            ],
        ];
    }

    private function validCoordinate(mixed $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        if (! is_numeric($value)) {
            return false;
        }

        $number = (float) $value;

        return $number !== 0.0;
    }

    private function criticalHealthAlertsToday()
    {
        /*
         * Dashboard:
         * Solo alertas críticas de salud del día actual.
         *
         * Criterio crítico:
         * - predicted_code >= 3
         * - o probability >= 0.80
         */
        $today = now()->toDateString();

        return DB::table('ai_predictions as p')
            ->leftJoin('user as u', 'u.id_user', '=', 'p.id_user')
            ->leftJoin('user_grup as ug', 'ug.id_user', '=', 'u.id_user')
            ->leftJoin('grupo as g', 'g.id_grupo', '=', 'ug.id_grupo')
            ->leftJoin('mision as m', function ($join) {
                $join->on('m.id_grupo', '=', 'g.id_grupo')
                    ->where('m.stat_mis', '=', 1);
            })
            ->select([
                'p.id_pred',
                'p.id_user',
                'p.predicted_code',
                'p.predicted_name',
                'p.probability',
                'p.horizon_sec',
                'p.model_version',
                'p.sensor_ts',
                'p.created_at',
                DB::raw("TRIM(CONCAT(COALESCE(u.nom_user, ''), ' ', COALESCE(u.apel_user, ''))) as user_name"),
                'u.rango',
                'u.matricula',
                'g.id_grupo',
                'g.nom_grup as group_name',
                'm.id_mis',
                'm.cod_mis',
                'm.nom_mis as mission_name',
            ])
            ->whereDate('p.created_at', $today)
            ->where(function ($query) {
                $query->where('p.predicted_code', '>=', 3)
                    ->orWhere('p.probability', '>=', 0.80);
            })
            ->orderByDesc('p.created_at')
            ->limit(20)
            ->get()
            ->unique('id_pred')
            ->values();
    }
}
