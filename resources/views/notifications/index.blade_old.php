@extends('layouts.app')

@section('title', 'Avisos')
@section('module', 'Administración')

@section('content')
@php
    $notificationsList = isset($notifications) && $notifications instanceof \Illuminate\Support\Collection
        ? $notifications
        : collect($notifications ?? []);

    $editing = $editingNotification ?? null;

    $isEditing = is_object($editing);

    $formAction = $isEditing
        ? route('notifications.update', $editing->id_not)
        : route('notifications.store');

    $formTitle = $isEditing ? 'Editar aviso' : 'Publicar nuevo aviso';

    $activeCount = $notificationsList
        ->filter(fn ($item) => is_object($item) && (int) ($item->status_not ?? 0) === 1)
        ->count();

    $expiredCount = $notificationsList
        ->filter(function ($item) {
            if (! is_object($item) || empty($item->date_end)) {
                return false;
            }

            return \Illuminate\Support\Carbon::parse($item->date_end)->lt(now()->startOfDay());
        })
        ->count();

    $typeLabel = function ($type) {
        return match ((string) $type) {
            'operativo' => 'Operativo',
            'critico' => 'Crítico',
            default => 'General',
        };
    };

    $typeBadge = function ($type) {
        return match ((string) $type) {
            'critico' => 'badge-red',
            'operativo' => 'badge-yellow',
            default => 'badge-blue',
        };
    };
@endphp

<div class="grid grid-3">
    <div class="card metric-card">
        <div class="metric-icon">📢</div>
        <div class="metric-label">Avisos registrados</div>
        <div class="metric-value">{{ $notificationsList->filter(fn ($item) => is_object($item))->count() }}</div>
        <div class="metric-help">Total cargado en pantalla.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">✅</div>
        <div class="metric-label">Avisos activos</div>
        <div class="metric-value">{{ $activeCount }}</div>
        <div class="metric-help">Visibles hasta su vencimiento.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">⏳</div>
        <div class="metric-label">Vencidos</div>
        <div class="metric-value">{{ $expiredCount }}</div>
        <div class="metric-help">Fecha final vencida.</div>
    </div>
</div>

<div class="card" style="margin-top:18px;">
    <div class="card-header">
        <div>
            <h2 class="card-title">{{ $formTitle }}</h2>
            <p class="card-subtitle">Los avisos administrativos se publican para todos los usuarios del sistema.</p>
        </div>

        @if($isEditing)
            <a class="btn" href="{{ route('notifications.index') }}">Cancelar edición</a>
        @endif
    </div>

    <div class="card-body">
        <form method="POST" action="{{ $formAction }}">
            @csrf

            @if($isEditing)
                @method('PUT')
            @endif

            {{-- target INTEGER: 0 = todos. No usar "all" porque la columna target es int. --}}
            <input type="hidden" name="target" value="0">

            <div class="form-grid">
                <div class="field">
                    <label>Título</label>
                    <input
                        name="titulo"
                        maxlength="120"
                        value="{{ old('titulo', $editing->titulo ?? '') }}"
                        placeholder="Ej.: Comunicado operativo"
                    >
                </div>

                <div class="field">
                    <label>Fecha final de vigencia</label>
                    <input
                        type="date"
                        name="date_end"
                        required
                        min="{{ now()->toDateString() }}"
                        value="{{ old('date_end', isset($editing->date_end) ? \Illuminate\Support\Str::substr((string) $editing->date_end, 0, 10) : '') }}"
                    >
                </div>

                <div class="field">
                    <label>Prioridad visual</label>
                    <select name="tipo_aviso">
                        @php $selectedType = old('tipo_aviso', $editing->tipo ?? 'general'); @endphp
                        <option value="general" @selected($selectedType === 'general')>General</option>
                        <option value="operativo" @selected($selectedType === 'operativo')>Operativo</option>
                        <option value="critico" @selected($selectedType === 'critico')>Crítico</option>
                    </select>
                </div>

                <div class="field">
                    <label>Estado</label>
                    <select name="status_not">
                        @php $selectedStatus = (int) old('status_not', $editing->status_not ?? 1); @endphp
                        <option value="1" @selected($selectedStatus === 1)>Activo</option>
                        <option value="0" @selected($selectedStatus === 0)>Inactivo</option>
                    </select>
                </div>

                <div class="field" style="grid-column:1/-1;">
                    <label>Mensaje del aviso</label>
                    <textarea
                        name="msg"
                        required
                        rows="4"
                        maxlength="2000"
                        placeholder="Escriba el aviso que será mostrado en las notificaciones."
                    >{{ old('msg', $editing->msg ?? '') }}</textarea>
                </div>
            </div>

            <div class="inline-actions" style="margin-top:18px;">
                <button class="btn btn-primary" type="submit">
                    {{ $isEditing ? 'Guardar cambios' : 'Publicar aviso' }}
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card" style="margin-top:18px;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Avisos registrados</h2>
            <p class="card-subtitle">Control de avisos visibles en la barra superior del sistema.</p>
        </div>
    </div>

    <div class="card-body">
        @if($notificationsList->filter(fn($item) => is_object($item))->isEmpty())
            <div class="empty">No hay avisos registrados.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Mensaje</th>
                            <th>Tipo</th>
                            <th>Vigencia</th>
                            <th>Destino</th>
                            <th>Estado</th>
                            <th>Creado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($notificationsList as $notice)
                            @continue(!is_object($notice))

                            @php
                                $isActive = (int) ($notice->status_not ?? 0) === 1;
                                $isExpired = ! empty($notice->date_end) && \Illuminate\Support\Carbon::parse($notice->date_end)->lt(now()->startOfDay());
                            @endphp

                            <tr>
                                <td>
                                    @if(!empty($notice->titulo))
                                        <strong>{{ $notice->titulo }}</strong><br>
                                    @endif

                                    {{ \Illuminate\Support\Str::limit($notice->msg ?? 'Aviso sin mensaje', 120) }}
                                </td>

                                <td>
                                    <span class="badge {{ $typeBadge($notice->tipo ?? 'general') }}">
                                        {{ $typeLabel($notice->tipo ?? 'general') }}
                                    </span>
                                </td>

                                <td>
                                    {{ !empty($notice->date_end) ? \Illuminate\Support\Str::substr((string) $notice->date_end, 0, 10) : '-' }}
                                    @if($isExpired)
                                        <br><span class="badge badge-red">Vencido</span>
                                    @endif
                                </td>

                                <td>
                                    <span class="badge badge-blue">
                                        {{ (int) ($notice->target ?? 0) === 0 ? 'Todos' : 'Cargo #' . (int) $notice->target }}
                                    </span>
                                </td>

                                <td>
                                    <span class="badge {{ $isActive ? 'badge-green' : 'badge-gray' }}">
                                        {{ $isActive ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>

                                <td>
                                    {{ !empty($notice->date_create) ? \Illuminate\Support\Str::substr((string) $notice->date_create, 0, 16) : '-' }}
                                </td>

                                <td>
                                    <div class="inline-actions">
                                        <a class="btn btn-blue" href="{{ route('notifications.edit', $notice->id_not) }}">Editar</a>

                                        @if($isActive)
                                            <form method="POST" action="{{ route('notifications.destroy', $notice->id_not) }}" onsubmit="return confirm('Confirma que deseas desactivar este aviso?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn" type="submit">Desactivar</button>
                                            </form>
                                        @else
                                            <span class="badge badge-gray">Sin acción</span>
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
@endsection
