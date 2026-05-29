
@extends('layouts.app')

@section('title', 'Gestor de dispositivos')
@section('module', 'Recursos')

@section('content')
@php
    $assignmentsPaginator = $assignments instanceof \Illuminate\Contracts\Pagination\Paginator ? $assignments : null;
    $assignmentsList = $assignmentsPaginator ? collect($assignments->items()) : collect($assignments ?? []);
    $users = collect($users ?? []);
    $items = collect($items ?? []);

    $activeCount = $assignmentsList
        ->filter(fn ($assignment) => (string)($assignment->estado ?? '') === 'activa')
        ->count();

    $deviceName = function ($assignment) {
        if (!empty($assignment->item)) {
            return $assignment->item->nombre ?? ('Equipo #' . ($assignment->id_item ?? '-'));
        }

        return $assignment->equipo_nombre ?? ('Equipo #' . ($assignment->id_item ?? '-'));
    };

    $userName = function ($user) {
        $name = trim((string)(($user->nom_user ?? '') . ' ' . ($user->apel_user ?? '')));

        return $name !== '' ? $name : ('Usuario #' . ($user->id_user ?? '-'));
    };

    $assignmentUserName = function ($assignment) use ($userName) {
        if (!empty($assignment->user)) {
            return $userName($assignment->user);
        }

        $name = trim((string)(($assignment->nom_user ?? '') . ' ' . ($assignment->apel_user ?? '')));
        return $name !== '' ? $name : ('Usuario #' . ($assignment->id_user ?? '-'));
    };

    $assignmentAssignerName = function ($assignment) use ($userName) {
        if (!empty($assignment->assigner)) {
            return $userName($assignment->assigner);
        }

        return !empty($assignment->id_asignador) ? ('Usuario #' . $assignment->id_asignador) : '-';
    };
@endphp

<div class="grid grid-3">
    <div class="card metric-card">
        <div class="metric-icon">📟</div>
        <div class="metric-label">Dispositivos disponibles</div>
        <div class="metric-value">{{ $items->count() }}</div>
        <div class="metric-help">Especializados con estado disponible y sin asignación activa.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">👤</div>
        <div class="metric-label">Usuarios activos</div>
        <div class="metric-value">{{ $users->count() }}</div>
        <div class="metric-help">Usuarios habilitados para recibir dispositivo.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">✅</div>
        <div class="metric-label">Asignaciones activas</div>
        <div class="metric-value">{{ $activeCount }}</div>
        <div class="metric-help">En la página actual.</div>
    </div>
</div>

<div class="card" style="margin-top:18px;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Asignar dispositivo especializado</h2>
            <p class="card-subtitle">
                Al asignar, el sistema genera un archivo .INO con el ID_USER del usuario designado.
            </p>
        </div>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('device-assignments.store') }}">
            @csrf

            <div class="form-grid">
                <div class="field">
                    <label>Usuario</label>
                    <select name="id_user" required>
                        <option value="">Seleccione usuario</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id_user }}" @selected((string)old('id_user') === (string)$user->id_user)>
                                {{ $userName($user) }}
                                @if(!empty($user->cargo))
                                    — {{ $user->cargo->nom_cargo ?? '' }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label>Dispositivo disponible</label>
                    <select name="id_item" required>
                        <option value="">Seleccione dispositivo</option>
                        @foreach($items as $item)
                            <option value="{{ $item->id_item }}" @selected((string)old('id_item') === (string)$item->id_item)>
                                {{ $item->nombre ?? ('Equipo ID ' . $item->id_item) }}
                                @if(!empty($item->categoria))
                                    — {{ $item->categoria }}
                                @endif
                                — Estado: {{ $item->estado_equipo ?? 'disponible' }}
                            </option>
                        @endforeach
                    </select>

                    @if($items->isEmpty())
                        <small style="color:#fca5a5;">
                            No hay dispositivos disponibles. Verifique inventario y asignaciones activas.
                        </small>
                    @endif
                </div>

                <div class="field" style="grid-column:1/-1;">
                    <label>Observaciones</label>
                    <textarea name="observaciones" rows="3" maxlength="1000" placeholder="Observaciones de asignación.">{{ old('observaciones') }}</textarea>
                </div>
            </div>

            <div class="inline-actions" style="margin-top:18px;">
                <button class="btn btn-primary" type="submit" {{ $items->isEmpty() ? 'disabled' : '' }}>
                    Asignar dispositivo
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card" style="margin-top:18px;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Asignaciones registradas</h2>
            <p class="card-subtitle">Historial, descarga de .INO y desasignación de dispositivos.</p>
        </div>
    </div>

    <div class="card-body">
        @if($assignmentsList->isEmpty())
            <div class="empty">No hay asignaciones registradas.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Dispositivo</th>
                            <th>Usuario</th>
                            <th>Fecha</th>
                            <th>Estado</th>
                            <th>Asignador</th>
                            <th style="width:330px;">Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($assignmentsList as $assignment)
                            <tr>
                                <td>
                                    <strong>{{ $deviceName($assignment) }}</strong>
                                    <br>
                                    <span style="color:#94a3b8;">ID item: {{ $assignment->id_item ?? '-' }}</span>
                                </td>

                                <td>
                                    <strong>{{ $assignmentUserName($assignment) }}</strong>
                                    <br>
                                    <span style="color:#94a3b8;">ID usuario: {{ $assignment->id_user ?? '-' }}</span>
                                </td>

                                <td>
                                    {{ !empty($assignment->fecha_asignacion) ? \Carbon\Carbon::parse($assignment->fecha_asignacion)->format('d/m/Y H:i') : '-' }}
                                </td>

                                <td>
                                    <span class="badge {{ (string)($assignment->estado ?? '') === 'activa' ? 'badge-green' : 'badge-gray' }}">
                                        {{ ucfirst((string)($assignment->estado ?? 'sin estado')) }}
                                    </span>
                                </td>

                                <td>{{ $assignmentAssignerName($assignment) }}</td>

                                <td>
                                    <div class="inline-actions">
                                        <a class="btn btn-blue" href="{{ route('device-assignments.show', $assignment->id_asignacion) }}">
                                            Ver
                                        </a>

                                        <a class="btn js-download-link"
                                           target="deviceAssignmentDownloadFrame"
                                           href="{{ route('device-assignments.download-ino', $assignment->id_asignacion) }}">
                                            Descargar .INO
                                        </a>

                                        <a class="btn js-download-link"
                                           target="deviceAssignmentDownloadFrame"
                                           href="{{ route('device-assignments.pdf', $assignment->id_asignacion) }}">
                                            Descargar PDF
                                        </a>

                                        @if((string)($assignment->estado ?? '') === 'activa')
                                            <form method="POST" action="{{ route('device-assignments.unassign', $assignment->id_asignacion) }}" onsubmit="return confirm('¿Confirma que desea desasignar este dispositivo?')">
                                                @csrf
                                                @method('PATCH')
                                                <button class="btn btn-danger" type="submit">Desasignar</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($assignmentsPaginator)
                <div style="margin-top:16px;">
                    {{ $assignmentsPaginator->links() }}
                </div>
            @endif
        @endif
    </div>
</div>

<iframe
    name="deviceAssignmentDownloadFrame"
    id="deviceAssignmentDownloadFrame"
    src="about:blank"
    style="display:none;width:0;height:0;border:0;"
></iframe>

<script>
(function () {
    document.querySelectorAll('.js-download-link').forEach(function (link) {
        link.addEventListener('click', function () {
            const original = link.textContent.trim();
            link.dataset.originalText = original;
            link.textContent = 'Descargando...';

            setTimeout(function () {
                link.textContent = link.dataset.originalText || original;
            }, 1800);
        });
    });
})();
</script>
@endsection
