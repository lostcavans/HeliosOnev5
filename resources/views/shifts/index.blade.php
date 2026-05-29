
@extends('layouts.app')

@section('title', 'Turnos')
@section('module', 'Administración')

@section('content')
@php
    $shiftsPaginator = null;

    if (isset($shifts) && $shifts instanceof \Illuminate\Contracts\Pagination\Paginator) {
        $shiftsPaginator = $shifts;
        $shiftsList = collect($shifts->items());
    } elseif (isset($shifts) && $shifts instanceof \Illuminate\Support\Collection) {
        $shiftsList = $shifts;
    } elseif (isset($shifts) && is_array($shifts)) {
        $shiftsList = collect($shifts);
    } else {
        $shiftsList = collect();
    }

    $editingShift = $editingShift ?? null;

    $openShiftForm = $errors->any()
        || old('nombre')
        || old('hora_inicio')
        || old('hora_fin')
        || old('descripcion')
        || !empty($editingShift);

    $isEditing = !empty($editingShift);
@endphp

<style>
    .shift-production-toolbar {
        margin-top: 18px;
        padding: 20px 22px !important;
        overflow: visible !important;
        border-radius: 22px;
        box-sizing: border-box;
    }

    .shift-toolbar-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        min-height: 54px;
    }

    .shift-toolbar-title {
        margin: 0 !important;
        padding: 0 0 2px 2px !important;
        line-height: 1.25 !important;
        color: #f8fafc;
        font-size: 22px;
        font-weight: 950;
    }

    .shift-toolbar-subtitle {
        margin-top: 5px;
        padding-left: 2px;
        color: #94a3b8;
        line-height: 1.45;
        font-size: 13px;
    }

    .shift-form-panel[hidden] {
        display: none !important;
    }

    .shift-form-panel {
        margin-top: 18px;
        animation: shiftFormIn .18s ease-out;
    }

    @keyframes shiftFormIn {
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

<div class="grid grid-3">
    <div class="card metric-card">
        <div class="metric-icon">🕒</div>
        <div class="metric-label">Turnos registrados</div>
        <div class="metric-value">{{ $shiftsPaginator ? $shiftsPaginator->total() : $shiftsList->count() }}</div>
        <div class="metric-help">Turnos operativos configurados.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">✅</div>
        <div class="metric-label">Módulo</div>
        <div class="metric-value">Activo</div>
        <div class="metric-help">Listo para producción.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">📋</div>
        <div class="metric-label">Gestión</div>
        <div class="metric-value">Turnos</div>
        <div class="metric-help">Registro y edición de horarios.</div>
    </div>
</div>

<div class="card shift-production-toolbar">
    <div class="shift-toolbar-inner">
        <div>
            <h2 class="shift-toolbar-title">Turnos</h2>
            <div class="shift-toolbar-subtitle">
                Vista operativa lista para producción. El formulario queda oculto hasta iniciar un nuevo registro.
            </div>
        </div>

        <button
            type="button"
            class="btn btn-primary"
            id="toggleShiftCreateForm"
            aria-controls="shiftCreatePanel"
            aria-expanded="{{ $openShiftForm ? 'true' : 'false' }}"
        >
            {{ $openShiftForm ? 'Ocultar formulario' : 'Registrar turno' }}
        </button>
    </div>
</div>

<div class="card shift-form-panel" id="shiftCreatePanel" @if(!$openShiftForm) hidden @endif>
    <div class="card-header">
        <div>
            <h2 class="card-title">{{ $isEditing ? 'Editar turno' : 'Registrar turno' }}</h2>
            <p class="card-subtitle">
                Configure el nombre del turno y su horario operativo.
            </p>
        </div>
    </div>

    <div class="card-body">
        <form
            method="POST"
            action="{{ $isEditing ? route('shifts.update', $editingShift) : route('shifts.store') }}"
        >
            @csrf

            @if($isEditing)
                @method('PUT')
            @endif

            <div class="form-grid">
                <div class="field">
                    <label>Nombre del turno</label>
                    <input
                        type="text"
                        name="nombre"
                        value="{{ old('nombre', $editingShift->nombre ?? '') }}"
                        maxlength="50"
                        required
                        placeholder="Ej.: Mañana, Tarde, Noche"
                    >
                    @error('nombre')
                        <small style="color:#fca5a5;">{{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label>Hora de inicio</label>
                    <input
                        type="time"
                        name="hora_inicio"
                        value="{{ old('hora_inicio', isset($editingShift->hora_inicio) ? substr((string) $editingShift->hora_inicio, 0, 5) : '') }}"
                        required
                    >
                    @error('hora_inicio')
                        <small style="color:#fca5a5;">{{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label>Hora de fin</label>
                    <input
                        type="time"
                        name="hora_fin"
                        value="{{ old('hora_fin', isset($editingShift->hora_fin) ? substr((string) $editingShift->hora_fin, 0, 5) : '') }}"
                        required
                    >
                    @error('hora_fin')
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
                    placeholder="Descripción breve del turno"
                >{{ old('descripcion', $editingShift->descripcion ?? '') }}</textarea>
                @error('descripcion')
                    <small style="color:#fca5a5;">{{ $message }}</small>
                @enderror
            </div>

            <div class="inline-actions" style="margin-top:18px;">
                <button class="btn btn-primary" type="submit">
                    {{ $isEditing ? 'Actualizar turno' : 'Registrar turno' }}
                </button>

                <button class="btn" type="button" id="cancelShiftCreateForm">
                    Ocultar
                </button>

                @if($isEditing)
                    <a class="btn" href="{{ route('shifts.index') }}">
                        Cancelar edición
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="card" style="margin-top:18px;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Turnos registrados</h2>
            <p class="card-subtitle">Listado operativo de turnos configurados.</p>
        </div>
    </div>

    <div class="card-body">
        @if($shiftsList->isEmpty())
            <div class="empty">No hay turnos registrados.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Turno</th>
                            <th>Inicio</th>
                            <th>Fin</th>
                            <th>Descripción</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($shiftsList as $shift)
                            @continue(!is_object($shift))

                            <tr>
                                <td><strong>{{ $shift->nombre ?? '-' }}</strong></td>
                                <td>{{ isset($shift->hora_inicio) ? substr((string) $shift->hora_inicio, 0, 5) : '-' }}</td>
                                <td>{{ isset($shift->hora_fin) ? substr((string) $shift->hora_fin, 0, 5) : '-' }}</td>
                                <td>{{ $shift->descripcion ?? '-' }}</td>
                                <td>
                                    <div class="inline-actions">
                                        <a class="btn" href="{{ route('shifts.edit', $shift) }}">
                                            Editar
                                        </a>

                                        <form
                                            method="POST"
                                            action="{{ route('shifts.destroy', $shift) }}"
                                            onsubmit="return confirm('¿Confirma eliminar este turno?')"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-red" type="submit">
                                                Eliminar
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($shiftsPaginator && method_exists($shiftsPaginator, 'links'))
                <div style="margin-top:18px;">
                    {{ $shiftsPaginator->links() }}
                </div>
            @endif
        @endif
    </div>
</div>

<script>
(function () {
    const panel = document.getElementById('shiftCreatePanel');
    const toggle = document.getElementById('toggleShiftCreateForm');
    const cancel = document.getElementById('cancelShiftCreateForm');

    if (!panel || !toggle) {
        return;
    }

    function setOpen(open) {
        if (open) {
            panel.removeAttribute('hidden');
            toggle.setAttribute('aria-expanded', 'true');
            toggle.textContent = 'Ocultar formulario';

            setTimeout(function () {
                panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 50);
        } else {
            panel.setAttribute('hidden', 'hidden');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.textContent = 'Registrar turno';
        }
    }

    toggle.addEventListener('click', function () {
        setOpen(panel.hasAttribute('hidden'));
    });

    cancel?.addEventListener('click', function () {
        setOpen(false);
    });
})();
</script>
@endsection
