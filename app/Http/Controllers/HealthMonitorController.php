<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HealthMonitorController extends Controller
{
    public function index(Request $request): View
    {
        $groups = $this->groupsWithMission();

        return view('health.index', [
            'groups' => $groups,
            'pollSeconds' => 5,
        ]);
    }

    public function groupData(Request $request, int|string $group): JsonResponse
    {
        $groupIds = collect(explode(',', (string) $group))
            ->map(fn ($id) => (int) trim($id))
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        if ($groupIds->isEmpty()) {
            return response()->json([
                'ok' => false,
                'message' => 'Seleccione al menos un grupo.',
                'generated_at' => now()->toDateTimeString(),
                'groups' => [],
            ], 422);
        }

        $groups = $this->groupsWithMission($groupIds);

        $members = DB::table('user_grup as ug')
            ->join('user as u', 'u.id_user', '=', 'ug.id_user')
            ->leftJoin('cargo as c', 'c.id_cargo', '=', 'u.id_cargo')
            ->select([
                'ug.id_grupo',
                'u.id_user',
                'u.nom_user',
                'u.apel_user',
                'u.foto_user',
                'u.status_user',
                'u.rango',
                'u.matricula',
                'u.tipo_sangre',
                'u.especialidad',
                'c.nom_cargo',
                'c.peso_acceso',
            ])
            ->whereIn('ug.id_grupo', $groupIds)
            ->where('u.status_user', 1)
            ->orderBy('ug.id_grupo')
            ->orderBy('u.nom_user')
            ->get();

        $userIds = $members->pluck('id_user')->map(fn ($id) => (int) $id)->unique()->values();

        $bpmByUser = $this->latestBpmByUsers($userIds);
        $gasByUser = $this->latestGasByUsers($userIds);
        $gpsByUser = $this->latestGpsByUsers($userIds);
        $predictionByUser = $this->latestPredictionTodayByUsers($userIds);

        $membersByGroup = $members
            ->groupBy('id_grupo')
            ->map(function (Collection $rows) use ($bpmByUser, $gasByUser, $gpsByUser, $predictionByUser) {
                return $rows->map(function ($member) use ($bpmByUser, $gasByUser, $gpsByUser, $predictionByUser) {
                    $idUser = (int) $member->id_user;
                    $bpm = $bpmByUser->get($idUser);
                    $gas = $gasByUser->get($idUser);
                    $gps = $gpsByUser->get($idUser);
                    $prediction = $predictionByUser->get($idUser);

                    return [
                        'id_user' => $idUser,
                        'name' => trim((string) (($member->nom_user ?? '') . ' ' . ($member->apel_user ?? ''))),
                        'cargo' => $member->nom_cargo,
                        'rango' => $member->rango,
                        'matricula' => $member->matricula,
                        'tipo_sangre' => $member->tipo_sangre,
                        'especialidad' => $member->especialidad,
                        'photo_url' => route('users.photo', $idUser),
                        'bpm' => $bpm ? [
                            'value' => $this->numberOrNull($bpm->bpm ?? null),
                            'spo2' => $this->numberOrNull($bpm->SPo2 ?? null),
                            'timestamp' => (string) ($bpm->timestamp ?? ''),
                            'status' => $this->vitalsStatus($bpm->bpm ?? null, $bpm->SPo2 ?? null),
                        ] : null,
                        'gas' => $gas ? [
                            'mq4_ppm' => $this->numberOrNull($gas->mq4_ppm ?? null),
                            'mq7_ppm' => $this->numberOrNull($gas->mq7_ppm ?? null),
                            'mq8_ppm' => $this->numberOrNull($gas->mq8_ppm ?? null),
                            'timestamp' => (string) ($gas->timestamp ?? ''),
                            'status' => $this->gasStatus($gas),
                        ] : null,
                        'gps' => $gps ? [
                            'latitude' => $this->numberOrNull($gps->latitude ?? null),
                            'longitude' => $this->numberOrNull($gps->longitude ?? null),
                            'speed' => $this->numberOrNull($gps->speed ?? null),
                            'altitude' => $this->numberOrNull($gps->altitude ?? null),
                            'satelites' => $gps->satelites ?? null,
                            'timestamp' => (string) ($gps->timestamp ?? ''),
                        ] : null,
                        'prediction' => $prediction ? [
                            'predicted_code' => $prediction->predicted_code,
                            'predicted_name' => $prediction->predicted_name ?: ('Código ' . $prediction->predicted_code),
                            'probability' => $this->numberOrNull($prediction->probability ?? null),
                            'horizon_sec' => $prediction->horizon_sec ?? 0,
                            'model_version' => $prediction->model_version ?? null,
                            'sensor_ts' => (string) ($prediction->sensor_ts ?? ''),
                            'created_at' => (string) ($prediction->created_at ?? ''),
                            'status' => $this->predictionStatus($prediction),
                        ] : null,
                    ];
                })->values();
            });

        $payloadGroups = $groups->map(function ($group) use ($membersByGroup) {
            return [
                'id_grupo' => (int) $group->id_grupo,
                'nom_grup' => $group->nom_grup,
                'mission' => [
                    'id_mis' => $group->id_mis ? (int) $group->id_mis : null,
                    'cod_mis' => $group->cod_mis,
                    'nom_mis' => $group->nom_mis,
                    'nivel_mis' => $group->nivel_mis,
                    'tipo_mis' => $group->tipo_mis,
                    'fec_mis' => $group->fec_mis,
                    'stat_mis' => $group->stat_mis,
                ],
                'members' => $membersByGroup->get($group->id_grupo, collect())->values(),
            ];
        })->values();

        return response()->json([
            'ok' => true,
            'generated_at' => now()->toDateTimeString(),
            'groups' => $payloadGroups,
        ]);
    }

    private function groupsWithMission(?Collection $onlyGroupIds = null): Collection
    {
        /*
         * Missão ativa:
         * - fin_mis null;
         * - stat_mis = 0 quando houver controle operacional assim.
         *
         * Para não sumir grupo já criado sem missão ativa, usamos LEFT JOIN.
         */
        $latestActiveMission = DB::table('mision as m1')
            ->select('m1.*')
            ->whereNull('m1.fin_mis')
            ->where(function ($query) {
                $query->where('m1.stat_mis', 0)
                    ->orWhereNull('m1.stat_mis');
            });

        $query = DB::table('grupo as g')
            ->leftJoinSub($latestActiveMission, 'm', function ($join) {
                $join->on('m.id_grupo', '=', 'g.id_grupo');
            })
            ->select([
                'g.id_grupo',
                'g.nom_grup',
                'g.stat_grupo',
                'm.id_mis',
                'm.cod_mis',
                'm.nom_mis',
                'm.nivel_mis',
                'm.tipo_mis',
                'm.fec_mis',
                'm.stat_mis',
                'm.fin_mis',
            ])
            ->where('g.stat_grupo', 1);

        if ($onlyGroupIds && $onlyGroupIds->isNotEmpty()) {
            $query->whereIn('g.id_grupo', $onlyGroupIds);
        }

        return $query
            ->orderBy('g.nom_grup')
            ->get()
            ->unique('id_grupo')
            ->values();
    }

    private function latestBpmByUsers(Collection $userIds): Collection
    {
        if ($userIds->isEmpty()) {
            return collect();
        }

        $today = now()->toDateString();

        return DB::table('bpm_data as b')
            ->join(DB::raw("
                (
                    SELECT id_user, MAX(timestamp) AS max_timestamp
                    FROM bpm_data
                    WHERE DATE(timestamp) = '{$today}'
                    GROUP BY id_user
                ) latest
            "), function ($join) {
                $join->on('latest.id_user', '=', 'b.id_user')
                    ->on('latest.max_timestamp', '=', 'b.timestamp');
            })
            ->whereIn('b.id_user', $userIds)
            ->select('b.*')
            ->get()
            ->keyBy(fn ($row) => (int) $row->id_user);
    }

    private function latestGasByUsers(Collection $userIds): Collection
    {
        if ($userIds->isEmpty()) {
            return collect();
        }

        $today = now()->toDateString();

        return DB::table('gas_data as g')
            ->join(DB::raw("
                (
                    SELECT id_user, MAX(timestamp) AS max_timestamp
                    FROM gas_data
                    WHERE DATE(timestamp) = '{$today}'
                    GROUP BY id_user
                ) latest
            "), function ($join) {
                $join->on('latest.id_user', '=', 'g.id_user')
                    ->on('latest.max_timestamp', '=', 'g.timestamp');
            })
            ->whereIn('g.id_user', $userIds)
            ->select('g.*')
            ->get()
            ->keyBy(fn ($row) => (int) $row->id_user);
    }

    private function latestGpsByUsers(Collection $userIds): Collection
    {
        if ($userIds->isEmpty()) {
            return collect();
        }

        $today = now()->toDateString();

        return DB::table('gps_data as g')
            ->join(DB::raw("
                (
                    SELECT id_user, MAX(timestamp) AS max_timestamp
                    FROM gps_data
                    WHERE DATE(timestamp) = '{$today}'
                    GROUP BY id_user
                ) latest
            "), function ($join) {
                $join->on('latest.id_user', '=', 'g.id_user')
                    ->on('latest.max_timestamp', '=', 'g.timestamp');
            })
            ->whereIn('g.id_user', $userIds)
            ->select('g.*')
            ->get()
            ->keyBy(fn ($row) => (int) $row->id_user);
    }

    private function latestPredictionTodayByUsers(Collection $userIds): Collection
    {
        if ($userIds->isEmpty()) {
            return collect();
        }

        $today = now()->toDateString();

        return DB::table('ai_predictions as p')
            ->join(DB::raw("
                (
                    SELECT id_user, MAX(created_at) AS max_created_at
                    FROM ai_predictions
                    WHERE DATE(created_at) = '{$today}'
                    GROUP BY id_user
                ) latest
            "), function ($join) {
                $join->on('latest.id_user', '=', 'p.id_user')
                    ->on('latest.max_created_at', '=', 'p.created_at');
            })
            ->whereIn('p.id_user', $userIds)
            ->select('p.*')
            ->get()
            ->keyBy(fn ($row) => (int) $row->id_user);
    }

    private function numberOrNull(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return round((float) $value, 2);
    }

    private function vitalsStatus(mixed $bpm, mixed $spo2): string
    {
        $bpm = $this->numberOrNull($bpm);
        $spo2 = $this->numberOrNull($spo2);

        if ($bpm === null && $spo2 === null) {
            return 'sin_datos';
        }

        if (($spo2 !== null && $spo2 < 90) || ($bpm !== null && ($bpm < 45 || $bpm > 140))) {
            return 'critico';
        }

        if (($spo2 !== null && $spo2 < 94) || ($bpm !== null && ($bpm < 55 || $bpm > 120))) {
            return 'alerta';
        }

        return 'normal';
    }

    private function gasStatus(object $gas): string
    {
        $mq4 = $this->numberOrNull($gas->mq4_ppm ?? null);
        $mq7 = $this->numberOrNull($gas->mq7_ppm ?? null);
        $mq8 = $this->numberOrNull($gas->mq8_ppm ?? null);

        if ($mq4 === null && $mq7 === null && $mq8 === null) {
            return 'sin_datos';
        }

        if (($mq7 !== null && $mq7 >= 70) || ($mq4 !== null && $mq4 >= 5000) || ($mq8 !== null && $mq8 >= 1000)) {
            return 'critico';
        }

        if (($mq7 !== null && $mq7 >= 35) || ($mq4 !== null && $mq4 >= 2500) || ($mq8 !== null && $mq8 >= 500)) {
            return 'alerta';
        }

        return 'normal';
    }

    private function predictionStatus(object $prediction): string
    {
        $code = (int) ($prediction->predicted_code ?? 0);
        $probability = (float) ($prediction->probability ?? 0);

        if ($code >= 3 || $probability >= 0.80) {
            return 'critico';
        }

        if ($code >= 2 || $probability >= 0.55) {
            return 'alerta';
        }

        return 'normal';
    }
}
