<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Mission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MapController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->boolean('ajax') || $request->expectsJson()) {
            return response()->json($this->mapPayload($request));
        }

        return view('maps.index', [
            'groups' => $this->activeGroups(),
            'missions' => $this->missionOptions(),
            'users' => $this->userOptions(),
            'initialFilters' => [
                'group_id' => $request->query('group_id', ''),
                'user_id' => $request->query('user_id', ''),
                'mission_id' => $request->query('mission_id', ''),
                'mission_status' => $request->query('mission_status', 'active'),
            ],
        ]);
    }

    public function groupSummary(Group $group): JsonResponse
    {
        $request = request()->merge([
            'group_id' => $group->id_grupo,
            'mission_status' => 'active',
            'limit' => 80,
        ]);

        return response()->json([
            'group' => [
                'id' => (int) $group->id_grupo,
                'name' => $group->nom_grup,
                'status' => (int) ($group->stat_grupo ?? 1),
            ],
            'mission' => $this->activeMissionForGroup((int) $group->id_grupo),
            'payload' => $this->mapPayload($request),
        ]);
    }

    /**
     * Foto segura do usuário no mapa.
     *
     * Não usa Route Model Binding, pois a tabela usa id_user.
     * Busca manualmente por user.id_user e tenta várias colunas possíveis de foto.
     */
    public function userPhoto(string|int $usuario): BinaryFileResponse|Response
    {
        if (! Schema::hasTable('user')) {
            abort(404);
        }

        $userId = (int) $usuario;

        if ($userId <= 0) {
            abort(404);
        }

        $userColumns = Schema::getColumnListing('user');
        $photoColumns = $this->availableUserPhotoColumns($userColumns);

        if ($photoColumns->isEmpty()) {
            abort(404);
        }

        $user = DB::table('user')
            ->select(array_merge(['id_user'], $photoColumns->all()))
            ->where('id_user', $userId)
            ->first();

        if (! $user) {
            abort(404);
        }

        $photo = $this->extractPhotoValue($user, $photoColumns);

        if ($photo === '') {
            abort(404);
        }

        if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://')) {
            return redirect()->away($photo);
        }

        $path = $this->resolveUserPhotoPath($photo);

        if (! $path) {
            abort(404);
        }

        return response()->file($path, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    private function mapPayload(Request $request): array
    {
        $mission = $this->selectedMission($request);
        $groupId = $this->integerOrNull($request->query('group_id'));
        $userId = $this->integerOrNull($request->query('user_id'));
        $missionId = $this->integerOrNull($request->query('mission_id'));
        $missionStatus = (string) $request->query('mission_status', 'active');
        $limit = max(20, min(300, (int) $request->query('limit', 150)));

        if ($mission && ! $groupId && ! empty($mission->id_grupo)) {
            $groupId = (int) $mission->id_grupo;
        }

        $users = $this->latestUserLocations($groupId, $userId, $limit);
        $missions = $this->missionMarkers($missionStatus, $missionId, $groupId, 80);

        return [
            'ok' => true,
            'generated_at' => now()->toDateTimeString(),
            'refresh_seconds' => 20,
            'default_center' => [
                'lat' => -16.489689,
                'lng' => -68.119293,
                'zoom' => 13,
            ],
            'filters' => [
                'group_id' => $groupId,
                'user_id' => $userId,
                'mission_id' => $missionId,
                'mission_status' => $missionStatus,
                'limit' => $limit,
            ],
            'summary' => [
                'users_with_location' => $users->count(),
                'mission_markers' => $missions->count(),
            ],
            'users' => $users->values(),
            'missions' => $missions->values(),
        ];
    }

    private function activeGroups(): Collection
    {
        if (! Schema::hasTable('grupo')) {
            return collect();
        }

        return Group::query()
            ->select(['id_grupo', 'nom_grup', 'stat_grupo'])
            ->where('stat_grupo', 1)
            ->orderBy('nom_grup')
            ->get();
    }

    private function missionOptions(): Collection
    {
        if (! Schema::hasTable('mision')) {
            return collect();
        }

        $columns = Schema::getColumnListing('mision');

        $select = collect([
            'id_mis',
            'cod_mis',
            'nom_mis',
            'tipo_mis',
            'nivel_mis',
            'id_grupo',
            'stat_mis',
            'fin_mis',
            'fec_mis',
        ])
            ->filter(fn ($column) => in_array($column, $columns, true))
            ->values()
            ->all();

        if (empty($select)) {
            return collect();
        }

        /*
         * Regla corregida:
         * En esta base de datos, una misión activa es stat_mis = 1.
         * No usamos fin_mis IS NULL porque hay misiones con stat_mis = 1
         * y fin_mis preenchido que siguen siendo consideradas activas por el sistema.
         */
        $query = Mission::query()
            ->select($select);

        if (in_array('stat_mis', $columns, true)) {
            $query->where('stat_mis', 1);
        }

        return $query
            ->orderByDesc(in_array('fec_mis', $columns, true) ? 'fec_mis' : 'id_mis')
            ->limit(250)
            ->get();
    }

    private function userOptions(): Collection
    {
        if (! Schema::hasTable('user')) {
            return collect();
        }

        $query = DB::table('user')
            ->select([
                'user.id_user',
                'user.nom_user',
                'user.apel_user',
                'user.id_cargo',
            ])
            ->where('user.status_user', 1)
            ->orderBy('user.nom_user')
            ->orderBy('user.apel_user')
            ->limit(500);

        if (Schema::hasTable('cargo')) {
            $query
                ->leftJoin('cargo', 'cargo.id_cargo', '=', 'user.id_cargo')
                ->addSelect('cargo.nom_cargo');
        }

        return $query->get()
            ->map(function ($user) {
                return (object) [
                    'id_user' => (int) $user->id_user,
                    'name' => trim(($user->nom_user ?? '') . ' ' . ($user->apel_user ?? '')) ?: ('Usuario #' . $user->id_user),
                    'cargo' => $user->nom_cargo ?? 'Funcionario',
                ];
            });
    }

    private function latestUserLocations(?int $groupId, ?int $userId, int $limit): Collection
    {
        if (! Schema::hasTable('gps_data') || ! Schema::hasTable('user')) {
            return collect();
        }

        $gpsColumns = Schema::getColumnListing('gps_data');
        $timestampColumn = in_array('timestamp', $gpsColumns, true) ? 'timestamp' : null;
        $latColumn = in_array('latitude', $gpsColumns, true) ? 'latitude' : null;
        $lngColumn = in_array('longitude', $gpsColumns, true) ? 'longitude' : null;

        if (! $timestampColumn || ! $latColumn || ! $lngColumn || ! in_array('id_user', $gpsColumns, true)) {
            return collect();
        }

        $latestSubquery = DB::table('gps_data')
            ->select('id_user', DB::raw('MAX(`' . $timestampColumn . '`) as latest_ts'))
            ->whereNotNull($latColumn)
            ->whereNotNull($lngColumn)
            ->groupBy('id_user');

        $userColumns = Schema::getColumnListing('user');
        $photoColumns = $this->availableUserPhotoColumns($userColumns);

        $query = DB::table('gps_data as gps')
            ->joinSub($latestSubquery, 'latest_gps', function ($join) use ($timestampColumn) {
                $join->on('gps.id_user', '=', 'latest_gps.id_user')
                    ->on('gps.' . $timestampColumn, '=', 'latest_gps.latest_ts');
            })
            ->join('user as u', 'u.id_user', '=', 'gps.id_user')
            ->where('u.status_user', 1)
            ->whereNotNull('gps.' . $latColumn)
            ->whereNotNull('gps.' . $lngColumn)
            ->select([
                'u.id_user',
                'u.nom_user',
                'u.apel_user',
                'u.id_cargo',
                DB::raw('gps.`' . $latColumn . '` as latitude'),
                DB::raw('gps.`' . $lngColumn . '` as longitude'),
                DB::raw('gps.`' . $timestampColumn . '` as gps_timestamp'),
            ]);

        foreach ($photoColumns as $column) {
            $query->addSelect('u.' . $column);
        }

        if ($photoColumns->isEmpty()) {
            $query->addSelect(DB::raw('NULL as foto_user'));
        }

        if (in_array('speed', $gpsColumns, true)) {
            $query->addSelect(DB::raw('gps.`speed` as speed'));
        }

        if (in_array('altitude', $gpsColumns, true)) {
            $query->addSelect(DB::raw('gps.`altitude` as altitude'));
        }

        if (Schema::hasTable('cargo')) {
            $query
                ->leftJoin('cargo as c', 'c.id_cargo', '=', 'u.id_cargo')
                ->addSelect('c.nom_cargo', 'c.peso_acceso');
        }

        if ($groupId && Schema::hasTable('user_grup')) {
            $query
                ->join('user_grup as ug', 'ug.id_user', '=', 'u.id_user')
                ->where('ug.id_grupo', $groupId);
        }

        if ($userId) {
            $query->where('u.id_user', $userId);
        }

        return $query
            ->orderByDesc('gps.' . $timestampColumn)
            ->limit($limit)
            ->get()
            ->map(fn ($row) => $this->userMapPoint($row, $photoColumns));
    }

    private function missionMarkers(string $status, ?int $missionId, ?int $groupId, int $limit): Collection
    {
        if (! Schema::hasTable('mision')) {
            return collect();
        }

        $columns = Schema::getColumnListing('mision');

        if (! in_array('ubicacion_lat', $columns, true) || ! in_array('ubicacion_lng', $columns, true)) {
            return collect();
        }

        $query = DB::table('mision')
            ->whereNotNull('ubicacion_lat')
            ->whereNotNull('ubicacion_lng')
            ->select([
                'id_mis',
                'cod_mis',
                'nom_mis',
                'tipo_mis',
                'nivel_mis',
                'id_grupo',
                'stat_mis',
                'fin_mis',
                'fec_mis',
                'ubicacion_lat',
                'ubicacion_lng',
            ]);

        if ($missionId) {
            $query->where('id_mis', $missionId);
        } elseif ($groupId) {
            $query->where('id_grupo', $groupId);
        }

        if ($status === 'active') {
            /*
             * Activa = stat_mis = 1.
             * No filtrar por fin_mis, porque en esta base existen misiones con
             * stat_mis = 1 y fin_mis preenchido que deben seguir apareciendo.
             */
            $query->where('stat_mis', 1);
        } elseif ($status === 'closed') {
            $query->where('stat_mis', 0);
        }

        return $query
            ->orderByDesc('fec_mis')
            ->limit($limit)
            ->get()
            ->map(function ($mission) {
                return [
                    'id' => (int) $mission->id_mis,
                    'code' => $mission->cod_mis ?? ('MIS-' . $mission->id_mis),
                    'name' => $mission->nom_mis ?? $mission->cod_mis ?? 'Misión',
                    'type' => $mission->tipo_mis ?? 'Sin tipo',
                    'priority' => $mission->nivel_mis ?? '-',
                    'group_id' => $mission->id_grupo ? (int) $mission->id_grupo : null,
                    'status' => ((int) ($mission->stat_mis ?? 0) === 1) ? 'active' : 'closed',
                    'status_label' => ((int) ($mission->stat_mis ?? 0) === 1) ? 'En curso' : 'Concluida',
                    'lat' => (float) $mission->ubicacion_lat,
                    'lng' => (float) $mission->ubicacion_lng,
                    'started_at' => $mission->fec_mis ? (string) $mission->fec_mis : null,
                    'finished_at' => $mission->fin_mis ? (string) $mission->fin_mis : null,
                ];
            });
    }

    private function selectedMission(Request $request): ?object
    {
        $missionId = $this->integerOrNull($request->query('mission_id'));

        if (! $missionId || ! Schema::hasTable('mision')) {
            return null;
        }

        return DB::table('mision')
            ->where('id_mis', $missionId)
            ->first();
    }

    private function activeMissionForGroup(int $groupId): ?array
    {
        if (! Schema::hasTable('mision')) {
            return null;
        }

        $mission = DB::table('mision')
            ->where('id_grupo', $groupId)
            ->where('stat_mis', 1)
            ->orderByDesc('fec_mis')
            ->first();

        if (! $mission) {
            return null;
        }

        return [
            'id' => (int) $mission->id_mis,
            'code' => $mission->cod_mis ?? ('MIS-' . $mission->id_mis),
            'name' => $mission->nom_mis ?? $mission->cod_mis ?? 'Misión',
            'type' => $mission->tipo_mis ?? null,
            'priority' => $mission->nivel_mis ?? null,
            'started_at' => $mission->fec_mis ?? null,
        ];
    }

    private function userMapPoint(object $row, Collection $photoColumns): array
    {
        $name = trim(($row->nom_user ?? '') . ' ' . ($row->apel_user ?? ''));
        $initials = collect(explode(' ', $name))
            ->filter()
            ->map(fn ($part) => mb_substr((string) $part, 0, 1))
            ->take(2)
            ->join('');

        $photo = $this->extractPhotoValue($row, $photoColumns);
        $photoUrl = $photo !== '' ? $this->photoUrl((int) $row->id_user, $photo) : null;

        return [
            'id' => (int) $row->id_user,
            'name' => $name ?: ('Usuario #' . $row->id_user),
            'initials' => $initials ?: 'U',
            'cargo' => $row->nom_cargo ?? 'Funcionario',
            'access_weight' => isset($row->peso_acceso) ? (int) $row->peso_acceso : null,
            'lat' => (float) $row->latitude,
            'lng' => (float) $row->longitude,
            'timestamp' => $row->gps_timestamp ? (string) $row->gps_timestamp : null,
            'speed' => $row->speed ?? null,
            'altitude' => $row->altitude ?? null,
            'has_photo' => $photoUrl !== null,
            'photo_url' => $photoUrl,
            'photo_debug' => config('app.debug') ? $photo : null,
        ];
    }

    private function availableUserPhotoColumns(array $userColumns): Collection
    {
        $possible = [
            'foto_user',
            'foto_path',
            'photo',
            'avatar',
            'avatar_user',
            'img_user',
            'image',
            'profile_photo',
            'profile_photo_path',
            'foto',
            'user_photo',
        ];

        return collect($possible)
            ->filter(fn ($column) => in_array($column, $userColumns, true))
            ->values();
    }

    private function extractPhotoValue(object $row, Collection $photoColumns): string
    {
        foreach ($photoColumns as $column) {
            if (isset($row->{$column}) && trim((string) $row->{$column}) !== '') {
                return trim((string) $row->{$column});
            }
        }

        return '';
    }

    /**
     * Retorna URL da foto somente quando o arquivo local realmente existe.
     * Isso evita erro 404 no console para usuários sem arquivo físico.
     */
    private function photoUrl(int $userId, string $photo): ?string
    {
        if ($photo === '') {
            return null;
        }

        if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://')) {
            return $photo;
        }

        if (! $this->resolveUserPhotoPath($photo)) {
            return null;
        }

        if (Route::has('maps.user-photo')) {
            return route('maps.user-photo', $userId) . '?v=' . substr(md5($photo), 0, 10);
        }

        if (Route::has('users.photo')) {
            return route('users.photo', $userId) . '?v=' . substr(md5($photo), 0, 10);
        }

        $clean = $this->cleanPhotoPath($photo);

        return asset('storage/' . $clean);
    }

    private function resolveUserPhotoPath(string $photo): ?string
    {
        $clean = $this->cleanPhotoPath($photo);

        if ($clean !== '') {
            $candidates = [
                storage_path('app/public/' . $clean),
                storage_path('app/' . $clean),
                public_path('storage/' . $clean),
                public_path($clean),
            ];

            foreach ($candidates as $candidate) {
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }

        $normalizedOriginal = str_replace('\\', '/', trim($photo));

        if (preg_match('#^[A-Za-z]:/#', $normalizedOriginal) && is_file($normalizedOriginal)) {
            return $normalizedOriginal;
        }

        return null;
    }

    private function cleanPhotoPath(string $photo): string
    {
        $clean = trim($photo);

        if ($clean === '') {
            return '';
        }

        $clean = str_replace('\\', '/', $clean);
        $clean = ltrim($clean, '/');

        $clean = preg_replace('#^.*?/storage/app/public/#i', '', $clean);
        $clean = preg_replace('#^storage/app/public/#i', '', $clean);
        $clean = preg_replace('#^app/public/#i', '', $clean);
        $clean = preg_replace('#^public/#i', '', $clean);
        $clean = preg_replace('#^storage/#i', '', $clean);

        return $clean ?: '';
    }

    private function integerOrNull(mixed $value): ?int
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        $int = (int) $value;

        return $int > 0 ? $int : null;
    }
}
