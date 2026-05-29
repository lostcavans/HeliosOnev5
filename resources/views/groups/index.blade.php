@extends('layouts.app')

@section('title', 'ABM de grupos')
@section('module', 'Administración')

@section('content')
@php
    $groups = collect($groups ?? []);
    $availableUsers = collect($availableUsers ?? []);

    $memberName = function ($user) {
        return trim(($user->nom_user ?? '') . ' ' . ($user->apel_user ?? '')) ?: ('Usuario #' . ($user->id_user ?? '-'));
    };

    $openCreateGroupForm = old('nom_grup') || ($errors->any() && !old('id_grupo'));
    $openAssignGroupForm = old('id_grupo') || old('id_user');
@endphp

<div class="grid grid-3">
    <div class="card metric-card">
        <div class="metric-icon">🧩</div>
        <div class="metric-label">Grupos registrados</div>
        <div class="metric-value">{{ $groups->count() }}</div>
        <div class="metric-help">Equipos operativos.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">👨‍🚒</div>
        <div class="metric-label">Bomberos/Médicos sin grupo</div>
        <div class="metric-value">{{ $availableUsers->count() }}</div>
        <div class="metric-help">Peso acceso 1 y activos.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">✅</div>
        <div class="metric-label">Grupos libres</div>
        <div class="metric-value">
            {{ $groups->filter(fn($group) => method_exists($group, 'isFree') ? $group->isFree() : true)->count() }}
        </div>
        <div class="metric-help">Disponibles para misión.</div>
    </div>
</div>

<style>
    .groups-action-toolbar {
        margin-top: 18px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
    }

    .groups-action-toolbar .hint {
        color: #94a3b8;
        font-size: 13px;
        line-height: 1.45;
    }

    .group-form-panel[hidden] {
        display: none !important;
    }

    .group-form-panel {
        animation: groupFormIn .18s ease-out;
    }

    @keyframes groupFormIn {
        from {
            opacity: 0;
            transform: translateY(-8px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>


<div class="card groups-action-toolbar">
    <div>
        <h2 class="card-title" style="margin:0;">Gestión de grupos</h2>
        <div class="hint">
            Los formularios se mantienen ocultos para dejar limpia la vista principal.
        </div>
    </div>

    <div class="inline-actions">
        <button
            type="button"
            class="btn btn-primary"
            id="showCreateGroupForm"
            aria-controls="createGroupPanel"
            aria-expanded="{{ $openCreateGroupForm ? 'true' : 'false' }}"
        >
            Crear nuevo grupo
        </button>

        <button
            type="button"
            class="btn btn-blue"
            id="showAssignGroupForm"
            aria-controls="assignGroupPanel"
            aria-expanded="{{ $openAssignGroupForm ? 'true' : 'false' }}"
        >
            Asignar a grupo existente
        </button>
    </div>
</div>

<div class="grid grid-2" id="groupFormPanels" style="margin-top:18px;">

    <div class="card group-form-panel" id="createGroupPanel" @if(!$openCreateGroupForm) hidden @endif>
        <div class="card-header">
            <div>
                <h2 class="card-title">Crear nuevo grupo</h2>
                <p class="card-subtitle">Solo puede agregar bomberos y médicos activos sin grupo.</p>
            </div>
        </div>

        <div class="card-body">
            <form method="POST" action="{{ route('groups.store') }}">
                @csrf

                <div class="field">
                    <label>Nombre del grupo</label>
                    <input name="nom_grup" required minlength="2" maxlength="50" value="{{ old('nom_grup') }}" placeholder="Ej.: Grupo Alfa">
                </div>

                <div class="field" style="margin-top:14px;">
                    <label>Miembros disponibles</label>

                    @if($availableUsers->isEmpty())
                        <div class="empty">No hay bomberos o médicos disponibles sin grupo.</div>
                    @else
                        <div class="check-list" style="display:grid;gap:10px;max-height:310px;overflow:auto;padding-right:8px;">
                            @foreach($availableUsers as $user)
                                <label style="display:flex;gap:10px;align-items:flex-start;padding:10px;border:1px solid rgba(255,255,255,.08);border-radius:12px;background:rgba(255,255,255,.035);">
                                    <input type="checkbox" name="members[]" value="{{ $user->id_user }}">
                                    <span>
                                        <strong>{{ $memberName($user) }}</strong><br>
                                        <span style="color:#94a3b8;">
                                            {{ $user->cargo->nom_cargo ?? 'Cargo no definido' }}
                                            @if(!empty($user->CI_user))
                                                · CI {{ $user->CI_user }}
                                            @endif
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="inline-actions" style="margin-top:18px;">
                    <button class="btn btn-primary" type="submit">Crear grupo</button>
                    <button class="btn" type="button" data-hide-group-panel="createGroupPanel">Ocultar</button>
                    <a class="btn" href="{{ route('groups.create') }}">Pantalla completa</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card group-form-panel" id="assignGroupPanel" @if(!$openAssignGroupForm) hidden @endif>
        <div class="card-header">
            <div>
                <h2 class="card-title">Asignar a grupo existente</h2>
                <p class="card-subtitle">Designa un bombero o médico disponible a un grupo ya creado.</p>
            </div>
        </div>

        <div class="card-body">
            @if($groups->isEmpty())
                <div class="empty">Primero debe crear un grupo.</div>
            @elseif($availableUsers->isEmpty())
                <div class="empty">No hay bomberos o médicos disponibles sin grupo.</div>
            @else
                <form method="POST" action="{{ route('groups.assign') }}">
                    @csrf

                    <div class="field">
                        <label>Grupo</label>
                        <select name="id_grupo" required>
                            <option value="">Seleccione un grupo</option>
                            @foreach($groups as $group)
                                <option value="{{ $group->id_grupo }}">
                                    {{ $group->nom_grup }}
                                    @if(method_exists($group, 'isFree'))
                                        — {{ $group->isFree() ? 'Libre' : 'Ocupado' }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field" style="margin-top:14px;">
                        <label>Bombero/Médico disponible</label>
                        <select name="id_user" required>
                            <option value="">Seleccione un funcionario</option>
                            @foreach($availableUsers as $user)
                                <option value="{{ $user->id_user }}">
                                    {{ $memberName($user) }} — {{ $user->cargo->nom_cargo ?? 'Cargo no definido' }}
                                    @if(!empty($user->CI_user))
                                        — CI {{ $user->CI_user }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="inline-actions" style="margin-top:18px;">
                        <button class="btn btn-blue" type="submit">Asignar al grupo</button>
                        <button class="btn" type="button" data-hide-group-panel="assignGroupPanel">Ocultar</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>

<div class="card" style="margin-top:18px;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Grupos registrados</h2>
            <p class="card-subtitle">Control de miembros y disponibilidad operacional.</p>
        </div>
    </div>

    <div class="card-body">
        @if($groups->isEmpty())
            <div class="empty">No hay grupos registrados.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Grupo</th>
                            <th>Miembros</th>
                            <th>Detalle de miembros</th>
                            <th>Estado</th>
                            <th>Misión activa</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($groups as $group)
                            @php
                                $members = collect($group->members ?? []);
                                $free = method_exists($group, 'isFree') ? $group->isFree() : true;
                            @endphp

                            <tr>
                                <td>
                                    <strong>{{ $group->nom_grup }}</strong><br>
                                    <span style="color:#94a3b8;">ID {{ $group->id_grupo }}</span>
                                </td>

                                <td>
                                    <span class="badge badge-blue">{{ $members->count() }} miembro(s)</span>
                                </td>

                                <td>
                                    @if($members->isEmpty())
                                        <span style="color:#94a3b8;">Sin miembros</span>
                                    @else
                                        <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                            @foreach($members->take(6) as $member)
                                                <span class="badge badge-gray">
                                                    {{ $memberName($member) }}
                                                </span>
                                            @endforeach

                                            @if($members->count() > 6)
                                                <span class="badge badge-yellow">+{{ $members->count() - 6 }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>

                                <td>
                                    <span class="badge {{ $free ? 'badge-green' : 'badge-red' }}">
                                        {{ $free ? 'Libre' : 'Ocupado' }}
                                    </span>
                                </td>

                                <td>{{ $group->activeMission->cod_mis ?? '-' }}</td>

                                <td>
                                    <div class="inline-actions">
                                        <a class="btn btn-blue" href="{{ route('groups.edit', $group->id_grupo) }}">Editar</a>

                                        @if($free)
                                            <form method="POST" action="{{ route('groups.destroy', $group->id_grupo) }}" onsubmit="return confirm('Confirma que deseas eliminar este grupo?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn" type="submit">Eliminar</button>
                                            </form>
                                        @else
                                            <span class="badge badge-red">Misión activa</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<script>
(function () {
    const createPanel = document.getElementById('createGroupPanel');
    const assignPanel = document.getElementById('assignGroupPanel');
    const createButton = document.getElementById('showCreateGroupForm');
    const assignButton = document.getElementById('showAssignGroupForm');

    function setPanel(panel, button, open) {
        if (!panel || !button) {
            return;
        }

        if (open) {
            panel.removeAttribute('hidden');
            button.setAttribute('aria-expanded', 'true');

            setTimeout(function () {
                panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 50);
        } else {
            panel.setAttribute('hidden', 'hidden');
            button.setAttribute('aria-expanded', 'false');
        }
    }

    function openOnly(panelName) {
        if (panelName === 'create') {
            setPanel(createPanel, createButton, true);
            setPanel(assignPanel, assignButton, false);
            return;
        }

        if (panelName === 'assign') {
            setPanel(assignPanel, assignButton, true);
            setPanel(createPanel, createButton, false);
        }
    }

    createButton?.addEventListener('click', function () {
        const willOpen = createPanel?.hasAttribute('hidden');
        if (willOpen) {
            openOnly('create');
        } else {
            setPanel(createPanel, createButton, false);
        }
    });

    assignButton?.addEventListener('click', function () {
        const willOpen = assignPanel?.hasAttribute('hidden');
        if (willOpen) {
            openOnly('assign');
        } else {
            setPanel(assignPanel, assignButton, false);
        }
    });

    document.querySelectorAll('[data-hide-group-panel]').forEach(function (button) {
        button.addEventListener('click', function () {
            const id = button.getAttribute('data-hide-group-panel');
            const panel = document.getElementById(id);

            if (id === 'createGroupPanel') {
                setPanel(panel, createButton, false);
            }

            if (id === 'assignGroupPanel') {
                setPanel(panel, assignButton, false);
            }
        });
    });
})();
</script>

@endsection
