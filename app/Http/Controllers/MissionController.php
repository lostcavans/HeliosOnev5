<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMissionRequest;
use App\Models\Group;
use App\Models\Mission;
use App\Services\MissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class MissionController extends Controller
{
    public function index(): View
    {
        $missions = Mission::query()
            ->with('group')
            ->orderByDesc('fec_mis')
            ->paginate(20);

        $freeGroups = $this->availableGroupsWithoutActiveMission();

        return view('missions.index', [
            'missions' => $missions,
            'freeGroups' => $freeGroups,
            'groups' => $freeGroups,
        ]);
    }

    public function create(): View
    {
        $freeGroups = $this->availableGroupsWithoutActiveMission();

        return view('missions.create', [
            'freeGroups' => $freeGroups,
            'groups' => $freeGroups,
        ]);
    }

    public function store(StoreMissionRequest $request, MissionService $service): RedirectResponse
    {
        try {
            $data = $request->validated();

            /*
             * Protección adicional:
             * El grupo seleccionado no puede estar en una misión activa.
             * En esta base, misión activa = stat_mis = 1.
             */
            $groupId = (int) ($data['id_grupo'] ?? 0);

            if ($groupId > 0 && $this->groupHasActiveMission($groupId)) {
                return back()
                    ->withErrors('El grupo seleccionado ya está asignado a una misión activa.')
                    ->withInput();
            }

            $service->create($data);

            return redirect()
                ->route('missions.index')
                ->with('success', 'Misión registrada correctamente.');
        } catch (\Throwable $e) {
            return back()
                ->withErrors($e->getMessage())
                ->withInput();
        }
    }

    public function show(Mission $mision): View
    {
        return view('missions.show', [
            'mission' => $mision->load('group.members'),
        ]);
    }

    public function close(Mission $mission, MissionService $service): RedirectResponse
    {
        $service->close($mission);

        return back()->with('success', 'Misión finalizada correctamente.');
    }

    /**
     * Devuelve grupos activos que NO están en una misión activa.
     *
     * Regla funcional actual del sistema:
     * - Grupo activo: grupo.stat_grupo = 1
     * - Misión activa: mision.stat_mis = 1
     * - Grupo disponible: no aparece en mision.id_grupo con stat_mis = 1
     */
    private function availableGroupsWithoutActiveMission(): Collection
    {
        if (! Schema::hasTable('grupo')) {
            return collect();
        }

        $activeMissionGroupIds = collect();

        if (Schema::hasTable('mision')) {
            $activeMissionGroupIds = DB::table('mision')
                ->where('stat_mis', 1)
                ->whereNotNull('id_grupo')
                ->pluck('id_grupo')
                ->filter()
                ->unique()
                ->values();
        }

        $query = Group::query()
            ->where('stat_grupo', 1);

        if ($activeMissionGroupIds->isNotEmpty()) {
            $query->whereNotIn('id_grupo', $activeMissionGroupIds->all());
        }

        return $query
            ->orderBy('nom_grup')
            ->get();
    }

    private function groupHasActiveMission(int $groupId): bool
    {
        if ($groupId <= 0 || ! Schema::hasTable('mision')) {
            return false;
        }

        return DB::table('mision')
            ->where('id_grupo', $groupId)
            ->where('stat_mis', 1)
            ->exists();
    }
}
