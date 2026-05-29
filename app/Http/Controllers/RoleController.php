<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Services\AuditService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (! $this->canManageRoles()) {
            return $this->denyAccess();
        }

        return view('roles.index', [
            'roles' => $this->visibleRoles(),
            'editingRole' => null,
            'rbacMatrix' => $this->rbacMatrix(),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! $this->canManageRoles()) {
            return $this->denyAccess();
        }

        return view('roles.index', [
            'roles' => $this->visibleRoles(),
            'editingRole' => null,
            'rbacMatrix' => $this->rbacMatrix(),
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        if (! $this->canManageRoles()) {
            return $this->denyAccess();
        }

        $data = $request->validate([
            'nom_cargo' => [
                'required',
                'string',
                'max:100',
                Rule::unique('cargo', 'nom_cargo'),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
            /*
             * Regla funcional RBAC:
             * El módulo de cargos no permite crear cargos Super_ADM / peso 3.
             */
            'peso_acceso' => ['required', 'integer', 'in:1,2'],
            'stat_cargo' => ['nullable', 'integer', 'in:0,1'],
        ], [
            'nom_cargo.required' => 'El nombre del cargo es obligatorio.',
            'nom_cargo.unique' => 'Ya existe un cargo registrado con este nombre.',
            'peso_acceso.required' => 'El peso de acceso es obligatorio.',
            'peso_acceso.in' => 'No está permitido registrar cargos con peso 3 desde este módulo.',
        ]);

        $data['stat_cargo'] = (int) ($data['stat_cargo'] ?? 1);

        $role = Role::create($data);

        $audit->log('crear', 'cargo', (int) $role->id_cargo, $data);

        return redirect()
            ->route('roles.index')
            ->with('success', 'Cargo creado correctamente.');
    }

    public function show(Role $cargo): View|RedirectResponse
    {
        if (! $this->canManageRoles()) {
            return $this->denyAccess();
        }

        if ($this->isReservedRole($cargo)) {
            return redirect()
                ->route('roles.index')
                ->withErrors('No está permitido visualizar cargos con peso 3.');
        }

        return view('roles.index', [
            'roles' => $this->visibleRoles(),
            'editingRole' => $cargo,
            'rbacMatrix' => $this->rbacMatrix(),
        ]);
    }

    public function edit(Role $cargo): View|RedirectResponse
    {
        if (! $this->canManageRoles()) {
            return $this->denyAccess();
        }

        if ($this->isReservedRole($cargo)) {
            return redirect()
                ->route('roles.index')
                ->withErrors('No está permitido editar cargos con peso 3.');
        }

        return view('roles.index', [
            'roles' => $this->visibleRoles(),
            'editingRole' => $cargo,
            'rbacMatrix' => $this->rbacMatrix(),
        ]);
    }

    public function update(Request $request, Role $cargo, AuditService $audit): RedirectResponse
    {
        if (! $this->canManageRoles()) {
            return $this->denyAccess();
        }

        if ($this->isReservedRole($cargo)) {
            return redirect()
                ->route('roles.index')
                ->withErrors('No está permitido modificar cargos con peso 3.');
        }

        $data = $request->validate([
            'nom_cargo' => [
                'required',
                'string',
                'max:100',
                Rule::unique('cargo', 'nom_cargo')->ignore($cargo->id_cargo, 'id_cargo'),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
            /*
             * Regla funcional RBAC:
             * El módulo nunca puede transformar un cargo en peso 3.
             */
            'peso_acceso' => ['required', 'integer', 'in:1,2'],
            'stat_cargo' => ['nullable', 'integer', 'in:0,1'],
        ], [
            'nom_cargo.required' => 'El nombre del cargo es obligatorio.',
            'nom_cargo.unique' => 'Ya existe otro cargo registrado con este nombre.',
            'peso_acceso.required' => 'El peso de acceso es obligatorio.',
            'peso_acceso.in' => 'No está permitido registrar ni editar cargos con peso 3 desde este módulo.',
        ]);

        $data['stat_cargo'] = (int) ($data['stat_cargo'] ?? 1);

        $cargo->update($data);

        $audit->log('actualizar', 'cargo', (int) $cargo->id_cargo, $data);

        return redirect()
            ->route('roles.index')
            ->with('success', 'Cargo actualizado correctamente.');
    }

    public function destroy(Role $cargo, AuditService $audit): RedirectResponse
    {
        if (! $this->canManageRoles()) {
            return $this->denyAccess();
        }

        if ($this->isReservedRole($cargo)) {
            return redirect()
                ->route('roles.index')
                ->withErrors('No está permitido desactivar cargos con peso 3.');
        }

        $cargo->update([
            'stat_cargo' => 0,
        ]);

        $audit->log('desactivar', 'cargo', (int) $cargo->id_cargo);

        return redirect()
            ->route('roles.index')
            ->with('success', 'Cargo desactivado correctamente.');
    }

    private function visibleRoles(): LengthAwarePaginator
    {
        /*
         * Regla funcional:
         * El módulo de cargos no lista, no crea, no edita y no desactiva cargos peso 3.
         * El peso 3 queda reservado para Super_ADM.
         */
        return Role::query()
            ->where('peso_acceso', '<>', 3)
            ->orderBy('peso_acceso')
            ->orderBy('nom_cargo')
            ->paginate(20);
    }

    private function isReservedRole(Role $cargo): bool
    {
        return (int) ($cargo->peso_acceso ?? 0) === 3;
    }

    private function canManageRoles(): bool
    {
        /*
         * Matriz RBAC:
         * ABM Cargos:
         * - Peso 1: No
         * - Peso 2 Administrativo/Técnico/Comandante: No
         * - Peso 3 Super_ADM: Total
         */
        return $this->currentAccessWeight() === 3;
    }

    private function currentAccessWeight(): int
    {
        $user = auth()->user();

        if (! $user) {
            return 0;
        }

        if (isset($user->cargo) && isset($user->cargo->peso_acceso)) {
            return (int) $user->cargo->peso_acceso;
        }

        if (isset($user->peso_acceso)) {
            return (int) $user->peso_acceso;
        }

        if (isset($user->id_cargo)) {
            $weight = DB::table('cargo')
                ->where('id_cargo', $user->id_cargo)
                ->value('peso_acceso');

            return (int) ($weight ?? 0);
        }

        return 0;
    }

    private function denyAccess(): RedirectResponse
    {
        $message = 'Acceso restringido por RBAC: el módulo Cargos es exclusivo para Super_ADM / peso 3.';

        if (request()->headers->get('referer')) {
            return redirect()
                ->back()
                ->withErrors($message);
        }

        return redirect('/')
            ->withErrors($message);
    }

    private function rbacMatrix(): array
    {
        return [
            ['Login / Logout', 'Sí', 'Sí', 'Sí', 'Sí', 'Sí'],
            ['Dashboard operativo', 'Ver', 'Ver', 'Ver', 'Ver', 'Total'],
            ['Actividades / Misiones activas', 'Ver', 'Ver', 'Ver', 'Ver / Supervisar', 'Total'],
            ['Misiones concluidas', 'Ver', 'Ver', 'Ver', 'Ver / Supervisar', 'Total'],
            ['Mapa general', 'Ver', 'Ver', 'Ver', 'Ver', 'Total'],
            ['Mapa por grupo', 'Ver propio grupo', 'Ver', 'Ver', 'Ver todos', 'Total'],
            ['Monitoreo de salud', 'Ver propio / grupo asignado', 'Ver', 'Ver', 'Ver todos', 'Total'],
            ['BPM / SpO2', 'Ver', 'Ver', 'Ver', 'Ver todos', 'Total'],
            ['Sensores de gases', 'Ver', 'Ver', 'Ver', 'Ver todos', 'Total'],
            ['GPS individual', 'Ver propio / grupo', 'Ver', 'Ver', 'Ver todos', 'Total'],
            ['Predicciones IA críticas', 'Ver', 'No', 'No', 'No', 'Total'],
            ['Alertas críticas en topbar', 'Ver si peso 1', 'No', 'No', 'No', 'Total'],
            ['ABM Usuarios', 'No', 'No', 'No', 'Ver opcional', 'Total'],
            ['Crear usuarios', 'No', 'No', 'No', 'No', 'Total'],
            ['Editar usuarios', 'No', 'No', 'No', 'No', 'Total'],
            ['Inactivar usuarios', 'No', 'No', 'No', 'No', 'Total, excepto Super_ADM'],
            ['Ver datos de Super_ADM', 'Solo nombre/cargo', 'Solo nombre/cargo', 'Solo nombre/cargo', 'Solo nombre/cargo', 'Propio perfil'],
            ['ABM Grupos', 'No', 'No', 'No', 'Gestionar', 'Total'],
            ['Crear grupo', 'No', 'No', 'No', 'Sí', 'Total'],
            ['Asignar miembros a grupo', 'No', 'No', 'No', 'Sí', 'Total'],
            ['Agregar Bombero/Médico sin grupo', 'No', 'No', 'No', 'Sí', 'Total'],
            ['ABM Misiones', 'No', 'No', 'No', 'Sí', 'Total'],
            ['Crear misión', 'No', 'No', 'No', 'Sí', 'Total'],
            ['Asignar grupo libre a misión', 'No', 'No', 'No', 'Sí', 'Total'],
            ['Cerrar misión', 'No', 'No', 'No', 'Sí', 'Total'],
            ['ABM Turnos', 'No', 'No', 'No', 'No', 'Total'],
            ['ABM Cargos', 'No', 'No', 'No', 'No', 'Total'],
            ['Inventario común', 'Ver', 'Gestionar', 'Ver', 'Ver / Supervisar', 'Total'],
            ['Inventario especializado', 'Ver asignado', 'Gestionar', 'Gestionar', 'Supervisar', 'Total'],
            ['Inventario de repuestos', 'No', 'Gestionar', 'Gestionar', 'Supervisar', 'Total'],
            ['Ingreso de productos', 'No', 'Sí', 'Sí', 'Sí', 'Total'],
            ['Generar guía PDF de ingreso', 'No', 'Sí', 'Sí', 'Sí', 'Total'],
            ['Mantenimiento', 'No', 'Ver', 'Gestionar asignados', 'Supervisar', 'Total'],
            ['Programar mantenimiento', 'No', 'No', 'Sí', 'Sí', 'Total'],
            ['Finalizar mantenimiento', 'No', 'No', 'Sí', 'Sí', 'Total'],
            ['Generar hoja PDF de mantenimiento', 'No', 'No', 'Sí', 'Sí', 'Total'],
            ['Gestor de dispositivos', 'No', 'No', 'Gestionar', 'Supervisar', 'Total'],
            ['Asignar equipo especializado a usuario', 'No', 'No', 'Sí', 'Sí', 'Total'],
            ['Generar archivo .ino', 'No', 'No', 'Sí', 'Sí', 'Total'],
            ['Generar PDF de designación', 'No', 'No', 'Sí', 'Sí', 'Total'],
            ['Bitácora / Logs', 'No', 'No', 'No', 'Ver', 'Total'],
            ['Reporte de logs', 'No', 'No', 'No', 'Ver', 'Total'],
            ['Reporte de misiones', 'No', 'Ver', 'Ver', 'Ver', 'Total'],
            ['Reporte de salud', 'Ver propio / grupo', 'Ver', 'Ver', 'Ver todos', 'Total'],
            ['Reporte de inventario', 'No', 'Ver', 'Ver', 'Ver', 'Total'],
            ['Exportar PDF reportes', 'No', 'Sí', 'Sí', 'Sí', 'Total'],
            ['Exportar CSV reportes', 'No', 'Sí', 'Sí', 'Sí', 'Total'],
            ['Avisos generales', 'Ver', 'Ver / Crear', 'Ver / Crear', 'Ver / Crear', 'Total'],
            ['Crear avisos para todos', 'No', 'Sí', 'Sí', 'Sí', 'Total'],
            ['Notificaciones de mantenimiento', 'Solo si asignado', 'No', 'Solo si asignado', 'Ver supervisión', 'Total'],
            ['Backup exportar', 'No', 'No', 'No', 'No', 'Total'],
            ['Backup importar', 'No', 'No', 'No', 'No', 'Total'],
            ['Integración API Helios', 'No', 'Ver parcial', 'Ver parcial', 'Ver parcial', 'Total'],
            ['Configuración del sistema', 'No', 'No', 'No', 'No', 'Total'],
        ];
    }
}
