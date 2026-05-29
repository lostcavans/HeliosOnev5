<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\HeliosUser;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GroupController extends Controller
{
    public function index(): View
    {
        $groups = Group::query()
            ->with(['members.cargo', 'activeMission'])
            ->orderBy('nom_grup')
            ->get();

        $availableUsers = $this->availableOperationalUsers();

        return view('groups.index', [
            'groups' => $groups,
            'availableUsers' => $availableUsers,
        ]);
    }

    public function create(): View
    {
        return view('groups.create', [
            'availableUsers' => $this->availableOperationalUsers(),
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $availableIds = $this->availableOperationalUsers()
            ->pluck('id_user')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $data = $request->validate([
            'nom_grup' => ['required', 'string', 'min:2', 'max:50', 'unique:grupo,nom_grup'],
            'members' => ['nullable', 'array'],
            'members.*' => ['integer', Rule::in($availableIds)],
        ], [
            'nom_grup.required' => 'El nombre del grupo es obligatorio.',
            'nom_grup.min' => 'El nombre del grupo debe tener al menos 2 caracteres.',
            'nom_grup.max' => 'El nombre del grupo no puede tener más de 50 caracteres.',
            'nom_grup.unique' => 'Ya existe un grupo con ese nombre.',
            'members.*.in' => 'Solo puede agregar bomberos o médicos activos que no tengan grupo.',
        ]);

        DB::transaction(function () use ($data, $audit) {
            $group = Group::create([
                'nom_grup' => trim((string) $data['nom_grup']),
                'stat_grupo' => 1,
            ]);

            $members = collect($data['members'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            if (! empty($members)) {
                $group->members()->sync($members);
            }

            $audit->log('crear', 'grupo', (int) $group->id_grupo, [
                'nom_grup' => $group->nom_grup,
                'members' => $members,
            ]);
        });

        return redirect()
            ->route('groups.index')
            ->with('success', 'Grupo creado correctamente.');
    }

    public function edit(Group $grupo): View
    {
        $grupo->load(['members.cargo', 'activeMission']);

        return view('groups.edit', [
            'group' => $grupo,
            'availableUsers' => $this->availableOperationalUsers($grupo),
        ]);
    }

    public function update(Request $request, Group $grupo, AuditService $audit): RedirectResponse
    {
        $availableIds = $this->availableOperationalUsers($grupo)
            ->pluck('id_user')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $data = $request->validate([
            'nom_grup' => [
                'required',
                'string',
                'min:2',
                'max:50',
                Rule::unique('grupo', 'nom_grup')->ignore($grupo->id_grupo, 'id_grupo'),
            ],
            'stat_grupo' => ['nullable', 'integer', 'in:0,1'],
            'members' => ['nullable', 'array'],
            'members.*' => ['integer', Rule::in($availableIds)],
        ], [
            'nom_grup.required' => 'El nombre del grupo es obligatorio.',
            'nom_grup.unique' => 'Ya existe otro grupo con ese nombre.',
            'members.*.in' => 'Solo puede agregar bomberos o médicos activos que no estén asignados a otro grupo.',
        ]);

        DB::transaction(function () use ($grupo, $data, $audit) {
            $members = collect($data['members'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            $grupo->update([
                'nom_grup' => trim((string) $data['nom_grup']),
                'stat_grupo' => (int) ($data['stat_grupo'] ?? 1),
            ]);

            $grupo->members()->sync($members);

            $audit->log('editar', 'grupo', (int) $grupo->id_grupo, [
                'nom_grup' => $grupo->nom_grup,
                'members' => $members,
            ]);
        });

        return redirect()
            ->route('groups.index')
            ->with('success', 'Grupo actualizado correctamente.');
    }

    public function assign(Request $request, AuditService $audit): RedirectResponse
    {
        $availableIds = $this->availableOperationalUsers()
            ->pluck('id_user')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $data = $request->validate([
            'id_grupo' => ['required', 'integer', 'exists:grupo,id_grupo'],
            'id_user' => ['required', 'integer', Rule::in($availableIds)],
        ], [
            'id_grupo.required' => 'Seleccione un grupo.',
            'id_grupo.exists' => 'El grupo seleccionado no existe.',
            'id_user.required' => 'Seleccione un bombero o médico disponible.',
            'id_user.in' => 'Solo puede asignar bomberos o médicos activos sin grupo.',
        ]);

        $group = Group::query()->findOrFail((int) $data['id_grupo']);
        $userId = (int) $data['id_user'];

        DB::transaction(function () use ($group, $userId, $audit) {
            /*
             * Seguridad: aunque el usuario debe venir sin grupo, eliminamos cualquier
             * asignación anterior para mantener regla funcional de un único grupo.
             */
            DB::table('user_grup')
                ->where('id_user', $userId)
                ->delete();

            $group->members()->syncWithoutDetaching([$userId]);

            $audit->log('asignar', 'user_grup', $userId, [
                'id_grupo' => (int) $group->id_grupo,
                'id_user' => $userId,
            ]);
        });

        return redirect()
            ->route('groups.index')
            ->with('success', 'Funcionario asignado correctamente al grupo.');
    }

    public function destroy(Group $grupo, AuditService $audit): RedirectResponse
    {
        if (method_exists($grupo, 'isFree') && ! $grupo->isFree()) {
            return back()->withErrors([
                'grupo' => 'No se puede eliminar un grupo con misión activa.',
            ]);
        }

        DB::transaction(function () use ($grupo, $audit) {
            $id = (int) $grupo->id_grupo;
            $name = $grupo->nom_grup;

            $grupo->members()->detach();
            $grupo->delete();

            $audit->log('eliminar', 'grupo', $id, [
                'nom_grup' => $name,
            ]);
        });

        return redirect()
            ->route('groups.index')
            ->with('success', 'Grupo eliminado correctamente.');
    }

    private function availableOperationalUsers(?Group $currentGroup = null): Collection
    {
        /*
         * Regla funcional:
         * Solo Bomberos y Médicos con cargo.peso_acceso = 1 y status_user = 1.
         * No deben pertenecer a otro grupo.
         *
         * En edición, se permite mantener los miembros actuales del grupo editado.
         */
        $assignedQuery = DB::table('user_grup')
            ->select('id_user');

        if ($currentGroup) {
            $assignedQuery->where('id_grupo', '<>', (int) $currentGroup->id_grupo);
        }

        return HeliosUser::query()
            ->select('user.*')
            ->with('cargo')
            ->join('cargo', 'cargo.id_cargo', '=', 'user.id_cargo')
            ->where('user.status_user', 1)
            ->where('cargo.peso_acceso', 1)
            ->where(function ($query) {
                $query
                    ->where('cargo.nom_cargo', 'like', '%Bombero%')
                    ->orWhere('cargo.nom_cargo', 'like', '%Medico%')
                    ->orWhere('cargo.nom_cargo', 'like', '%Médico%');
            })
            ->whereNotIn('user.id_user', $assignedQuery)
            ->orderBy('user.nom_user')
            ->orderBy('user.apel_user')
            ->get();
    }
}
