<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(): View
    {
        $activeMissions = $this->activeMissions();
        $closedMissions = $this->closedMissions();
        $freeGroups = $this->freeGroupsWithMembers();
        $mapData = $this->operationalMapData();

        return view('activities.index', [
            'activeMissions' => $activeMissions,
            'closedMissions' => $closedMissions,
            'freeGroups' => $freeGroups,
            'mapMissions' => $mapData['missions'],
            'mapStats' => $mapData['stats'],
            'mapMonthLabel' => now()->format('m/Y'),
        ]);
    }

    private function activeMissions()
    {
        /*
         * Misiones activas igual que el dashboard:
         * stat_mis = 1
         */
        return DB::table('mision as m')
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
            ->where('m.stat_mis', 1)
            ->orderByDesc('m.fec_mis')
            ->get();
    }

    private function closedMissions()
    {
        return DB::table('mision as m')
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
            ->where('m.stat_mis', 0)
            ->orderByDesc(DB::raw('COALESCE(m.fin_mis, m.fec_mis)'))
            ->limit(100)
            ->get();
    }

    private function freeGroupsWithMembers()
    {
        $activeGroupIds = DB::table('mision')
            ->where('stat_mis', 1)
            ->whereNotNull('id_grupo')
            ->pluck('id_grupo')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $groups = DB::table('grupo as g')
            ->select([
                'g.id_grupo',
                'g.nom_grup',
                'g.stat_grupo',
            ])
            ->where('g.stat_grupo', 1)
            ->when(! empty($activeGroupIds), function ($query) use ($activeGroupIds) {
                $query->whereNotIn('g.id_grupo', $activeGroupIds);
            })
            ->orderBy('g.nom_grup')
            ->get();

        $groupIds = $groups
            ->pluck('id_grupo')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $membersByGroup = collect();

        if (! empty($groupIds)) {
            $membersByGroup = DB::table('user_grup as ug')
                ->join('user as u', 'u.id_user', '=', 'ug.id_user')
                ->leftJoin('cargo as c', 'c.id_cargo', '=', 'u.id_cargo')
                ->select([
                    'ug.id_grupo',
                    'u.id_user',
                    'u.nom_user',
                    'u.apel_user',
                    'u.rango',
                    'u.matricula',
                    'u.especialidad',
                    'u.status_user',
                    'c.nom_cargo',
                ])
                ->whereIn('ug.id_grupo', $groupIds)
                ->where('u.status_user', 1)
                ->orderBy('u.nom_user')
                ->orderBy('u.apel_user')
                ->get()
                ->groupBy('id_grupo');
        }

        return $groups->map(function ($group) use ($membersByGroup) {
            $members = $membersByGroup->get($group->id_grupo, collect())->values();

            $group->members = $members;
            $group->members_count = $members->count();

            return $group;
        });
    }

    private function operationalMapData(): array
    {
        /*
         * Mapa de actividades igual al mapa operacional del dashboard:
         * - Por defecto en la vista: activas.
         * - Filtro: todas las misiones del mes.
         * - Filtro: concluidas del mes.
         * - Activas con bolita naranja.
         * - Concluidas con check verde.
         */
        $monthStart = now()->startOfMonth()->toDateTimeString();
        $monthEnd = now()->endOfMonth()->toDateTimeString();

        $rows = DB::table('mision as m')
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
            })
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

        return (float) $value !== 0.0;
    }
}
