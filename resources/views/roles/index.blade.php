
@extends('layouts.app')

@section('title', 'Cargos')
@section('module', 'Administración')

@section('content')
@php
    $editing = $editingRole ?? null;
    $isEditing = $editing instanceof \App\Models\Role;

    $formAction = $isEditing
        ? route('roles.update', $editing->id_cargo)
        : route('roles.store');

    $formTitle = $isEditing ? 'Editar cargo' : 'Registrar cargo';

    $rolesPaginator = $roles instanceof \Illuminate\Contracts\Pagination\Paginator ? $roles : null;
    $rolesCollection = $rolesPaginator ? collect($roles->items()) : collect($roles ?? []);

    $activeCount = $rolesCollection
        ->filter(fn ($role) => (int) ($role->stat_cargo ?? 0) === 1)
        ->count();

    $inactiveCount = $rolesCollection
        ->filter(fn ($role) => (int) ($role->stat_cargo ?? 0) === 0)
        ->count();

    $openRoleForm = $errors->any()
        || old('nom_cargo')
        || old('descripcion')
        || old('peso_acceso')
        || $isEditing;

    $weightLabel = function ($weight) {
        return match ((int) $weight) {
            1 => 'Bombero / Médico',
            2 => 'Administrativo / Técnico / Comandante',
            default => 'Reservado',
        };
    };

    $weightBadge = function ($weight) {
        return match ((int) $weight) {
            1 => 'badge-red',
            2 => 'badge-yellow',
            default => 'badge-gray',
        };
    };

    $rbacMatrix = $rbacMatrix ?? [];
@endphp

<style>
    .roles-production-toolbar {
        margin-top: 18px;
        padding: 20px 22px !important;
        overflow: visible !important;
        border-radius: 22px;
        box-sizing: border-box;
    }

    .roles-toolbar-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        min-height: 54px;
    }

    .roles-toolbar-title {
        margin: 0 !important;
        padding: 0 0 2px 2px !important;
        line-height: 1.25 !important;
        color: #f8fafc;
        font-size: 22px;
        font-weight: 950;
    }

    .roles-toolbar-subtitle {
        margin-top: 5px;
        padding-left: 2px;
        color: #94a3b8;
        line-height: 1.45;
        font-size: 13px;
    }

    .role-form-panel[hidden],
    .rbac-panel[hidden] {
        display: none !important;
    }

    .role-form-panel,
    .rbac-panel {
        margin-top: 18px;
        animation: rolePanelIn .18s ease-out;
    }

    @keyframes rolePanelIn {
        from { opacity: 0; transform: translateY(-8px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .rbac-table-wrap {
        max-height: 540px;
        overflow: auto;
        border-radius: 16px;
        border: 1px solid rgba(148, 163, 184, .18);
    }

    .rbac-table {
        min-width: 1040px;
    }

    .rbac-table th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: rgba(15, 23, 42, .96);
    }

    .rbac-table td:first-child,
    .rbac-table th:first-child {
        position: sticky;
        left: 0;
        z-index: 3;
        background: rgba(15, 23, 42, .96);
        min-width: 260px;
    }

    .rbac-note {
        color: #94a3b8;
        font-size: 13px;
        line-height: 1.45;
    }
</style>

<div class="grid grid-3">
    <div class="card metric-card">
        <div class="metric-icon">🛡️</div>
        <div class="metric-label">Cargos visibles</div>
        <div class="metric-value">{{ $rolesPaginator ? $rolesPaginator->total() : $rolesCollection->count() }}</div>
        <div class="metric-help">Peso 1 y peso 2 solamente.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">✅</div>
        <div class="metric-label">Activos en página</div>
        <div class="metric-value">{{ $activeCount }}</div>
        <div class="metric-help">Cargos disponibles para operación.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">⛔</div>
        <div class="metric-label">Inactivos en página</div>
        <div class="metric-value">{{ $inactiveCount }}</div>
        <div class="metric-help">Cargos desactivados.</div>
    </div>
</div>

<div class="card roles-production-toolbar">
    <div class="roles-toolbar-inner">
        <div>
            <h2 class="roles-toolbar-title">Cargos</h2>
            <div class="roles-toolbar-subtitle">
                Gestión de cargos bajo RBAC. Este módulo es exclusivo para Super_ADM / peso 3.
            </div>
        </div>

        <div class="inline-actions">
            <button
                type="button"
                class="btn btn-primary"
                id="toggleRoleCreateForm"
                aria-controls="roleCreatePanel"
                aria-expanded="{{ $openRoleForm ? 'true' : 'false' }}"
            >
                {{ $openRoleForm ? 'Ocultar formulario' : 'Registrar cargo' }}
            </button>

            <button
                type="button"
                class="btn"
                id="toggleRbacMatrix"
                aria-controls="rbacMatrixPanel"
                aria-expanded="false"
            >
                Ver matriz RBAC
            </button>
        </div>
    </div>
</div>

<div class="card role-form-panel" id="roleCreatePanel" @if(!$openRoleForm) hidden @endif>
    <div class="card-header">
        <div>
            <h2 class="card-title">{{ $formTitle }}</h2>
            <p class="card-subtitle">
                No se permite crear, editar ni desactivar cargos Super_ADM / peso 3 desde este módulo.
            </p>
        </div>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ $formAction }}">
            @csrf

            @if($isEditing)
                @method('PUT')
            @endif

            <div class="form-grid">
                <div class="field">
                    <label>Nombre del cargo</label>
                    <input
                        type="text"
                        name="nom_cargo"
                        value="{{ old('nom_cargo', $editing->nom_cargo ?? '') }}"
                        maxlength="100"
                        required
                        placeholder="Ej.: Bombero, Médico, Técnico"
                    >
                    @error('nom_cargo')
                        <small style="color:#fca5a5;">{{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label>Peso de acceso</label>
                    <select name="peso_acceso" required>
                        <option value="">Seleccione</option>
                        <option value="1" @selected((string) old('peso_acceso', $editing->peso_acceso ?? '') === '1')>
                            Peso 1 — Bombero / Médico
                        </option>
                        <option value="2" @selected((string) old('peso_acceso', $editing->peso_acceso ?? '') === '2')>
                            Peso 2 — Administrativo / Técnico / Comandante
                        </option>
                    </select>
                    @error('peso_acceso')
                        <small style="color:#fca5a5;">{{ $message }}</small>
                    @enderror
                    <small style="color:#94a3b8;">Peso 3 está reservado para Super_ADM y no se gestiona aquí.</small>
                </div>

                <div class="field">
                    <label>Estado</label>
                    <select name="stat_cargo">
                        <option value="1" @selected((string) old('stat_cargo', $editing->stat_cargo ?? 1) === '1')>Activo</option>
                        <option value="0" @selected((string) old('stat_cargo', $editing->stat_cargo ?? 1) === '0')>Inactivo</option>
                    </select>
                    @error('stat_cargo')
                        <small style="color:#fca5a5;">{{ $message }}</small>
                    @enderror
                </div>
            </div>

            <div class="field" style="margin-top:14px;">
                <label>Descripción</label>
                <textarea
                    name="descripcion"
                    rows="3"
                    maxlength="255"
                    placeholder="Descripción breve del cargo"
                >{{ old('descripcion', $editing->descripcion ?? '') }}</textarea>
                @error('descripcion')
                    <small style="color:#fca5a5;">{{ $message }}</small>
                @enderror
            </div>

            <div class="inline-actions" style="margin-top:18px;">
                <button class="btn btn-primary" type="submit">
                    {{ $isEditing ? 'Actualizar cargo' : 'Registrar cargo' }}
                </button>

                <button class="btn" type="button" id="cancelRoleCreateForm">
                    Ocultar
                </button>

                @if($isEditing)
                    <a class="btn" href="{{ route('roles.index') }}">
                        Cancelar edición
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="card rbac-panel" id="rbacMatrixPanel" hidden>
    <div class="card-header">
        <div>
            <h2 class="card-title">Matriz de Control de Acceso (RBAC)</h2>
            <p class="card-subtitle">
                Matriz informativa usada como referencia funcional para los permisos del sistema.
            </p>
        </div>
    </div>

    <div class="card-body">
        <p class="rbac-note">
            En este módulo, el ABM de cargos está restringido a <strong>Super_ADM / Peso 3</strong>.
            Los cargos de peso 3 no se listan ni se modifican desde esta pantalla.
        </p>

        <div class="rbac-table-wrap">
            <table class="rbac-table">
                <thead>
                    <tr>
                        <th>Módulo / Funcionalidad</th>
                        <th>Bombero / Médico<br>Peso 1</th>
                        <th>Administrativo<br>Peso 2</th>
                        <th>Técnico<br>Peso 2</th>
                        <th>Comandante<br>Peso 2</th>
                        <th>Super_ADM<br>Peso 3</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($rbacMatrix as $row)
                        <tr>
                            <td><strong>{{ $row[0] ?? '-' }}</strong></td>
                            <td>{{ $row[1] ?? '-' }}</td>
                            <td>{{ $row[2] ?? '-' }}</td>
                            <td>{{ $row[3] ?? '-' }}</td>
                            <td>{{ $row[4] ?? '-' }}</td>
                            <td>{{ $row[5] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card" style="margin-top:18px;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Cargos registrados</h2>
            <p class="card-subtitle">Listado operativo de cargos permitidos por RBAC.</p>
        </div>
    </div>

    <div class="card-body">
        @if($rolesCollection->isEmpty())
            <div class="empty">No hay cargos registrados.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Cargo</th>
                            <th>Peso</th>
                            <th>Descripción</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($rolesCollection as $role)
                            <tr>
                                <td><strong>{{ $role->nom_cargo ?? '-' }}</strong></td>
                                <td>
                                    <span class="badge {{ $weightBadge($role->peso_acceso ?? 0) }}">
                                        Peso {{ $role->peso_acceso ?? '-' }} — {{ $weightLabel($role->peso_acceso ?? 0) }}
                                    </span>
                                </td>
                                <td>{{ $role->descripcion ?? '-' }}</td>
                                <td>
                                    @if((int) ($role->stat_cargo ?? 0) === 1)
                                        <span class="badge badge-green">Activo</span>
                                    @else
                                        <span class="badge badge-gray">Inactivo</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="inline-actions">
                                        <a class="btn" href="{{ route('roles.edit', $role->id_cargo) }}">
                                            Editar
                                        </a>

                                        @if((int) ($role->stat_cargo ?? 0) === 1)
                                            <form
                                                method="POST"
                                                action="{{ route('roles.destroy', $role->id_cargo) }}"
                                                onsubmit="return confirm('¿Confirma desactivar este cargo?')"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-red" type="submit">
                                                    Desactivar
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($rolesPaginator && method_exists($rolesPaginator, 'links'))
                <div style="margin-top:18px;">
                    {{ $rolesPaginator->links() }}
                </div>
            @endif
        @endif
    </div>
</div>

<script>
(function () {
    const rolePanel = document.getElementById('roleCreatePanel');
    const roleToggle = document.getElementById('toggleRoleCreateForm');
    const roleCancel = document.getElementById('cancelRoleCreateForm');

    const rbacPanel = document.getElementById('rbacMatrixPanel');
    const rbacToggle = document.getElementById('toggleRbacMatrix');

    function setRolePanel(open) {
        if (!rolePanel || !roleToggle) {
            return;
        }

        if (open) {
            rolePanel.removeAttribute('hidden');
            roleToggle.setAttribute('aria-expanded', 'true');
            roleToggle.textContent = 'Ocultar formulario';

            setTimeout(function () {
                rolePanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 50);
        } else {
            rolePanel.setAttribute('hidden', 'hidden');
            roleToggle.setAttribute('aria-expanded', 'false');
            roleToggle.textContent = 'Registrar cargo';
        }
    }

    function setRbacPanel(open) {
        if (!rbacPanel || !rbacToggle) {
            return;
        }

        if (open) {
            rbacPanel.removeAttribute('hidden');
            rbacToggle.setAttribute('aria-expanded', 'true');
            rbacToggle.textContent = 'Ocultar matriz RBAC';

            setTimeout(function () {
                rbacPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 50);
        } else {
            rbacPanel.setAttribute('hidden', 'hidden');
            rbacToggle.setAttribute('aria-expanded', 'false');
            rbacToggle.textContent = 'Ver matriz RBAC';
        }
    }

    roleToggle?.addEventListener('click', function () {
        setRolePanel(rolePanel.hasAttribute('hidden'));
    });

    roleCancel?.addEventListener('click', function () {
        setRolePanel(false);
    });

    rbacToggle?.addEventListener('click', function () {
        setRbacPanel(rbacPanel.hasAttribute('hidden'));
    });
})();
</script>
@endsection
