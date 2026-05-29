@extends('layouts.app')

@section('title', 'Avisos')
@section('module', 'Comunicación operativa')

@section('content')
@php
    $notificationsList = collect($notifications ?? []);
    $rolesList = collect($roles ?? []);
    $editing = $editingNotification ?? null;
    $isEditing = $editing instanceof \App\Models\HeliosNotification;

    $openNoticeForm = $errors->any()
        || old('titulo')
        || old('msg')
        || old('date_end')
        || old('target')
        || old('tipo')
        || old('tipo_aviso')
        || old('status_not')
        || $isEditing;

    $getNoticeId = function ($notice) {
        return $notice->id_not ?? $notice->id ?? null;
    };

    $getNoticeTitle = function ($notice) {
        return $notice->titulo
            ?? $notice->title
            ?? 'Aviso operativo';
    };

    $getNoticeMessage = function ($notice) {
        return $notice->msg
            ?? $notice->message
            ?? $notice->mensaje
            ?? '-';
    };

    $getNoticeType = function ($notice) {
        return $notice->tipo
            ?? $notice->tipo_aviso
            ?? 'general';
    };

    $getNoticeStatus = function ($notice) {
        return (int) ($notice->status_not ?? $notice->status ?? 1);
    };

    $getNoticeDate = function ($notice, string $field) {
        $value = $notice->{$field} ?? null;

        if (!$value) {
            return '-';
        }

        try {
            return \Carbon\Carbon::parse($value)->format('d/m/Y H:i');
        } catch (\Throwable $e) {
            return (string) $value;
        }
    };

    $formAction = $isEditing && $getNoticeId($editing)
        ? route('notifications.update', $editing)
        : route('notifications.store');
@endphp

<style>
    .notice-production-toolbar {
        margin-top: 18px;
        padding: 20px 22px !important;
        overflow: visible !important;
        border-radius: 22px;
        box-sizing: border-box;
    }

    .notice-toolbar-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        min-height: 54px;
    }

    .notice-toolbar-title {
        margin: 0 !important;
        padding: 0 0 2px 2px !important;
        line-height: 1.25 !important;
        color: #f8fafc;
        font-size: 22px;
        font-weight: 950;
    }

    .notice-toolbar-subtitle {
        margin-top: 5px;
        padding-left: 2px;
        color: #94a3b8;
        line-height: 1.45;
        font-size: 13px;
    }

    .notice-form-panel[hidden] {
        display: none !important;
    }

    .notice-form-panel {
        margin-top: 18px;
        animation: noticeFormIn .18s ease-out;
    }

    @keyframes noticeFormIn {
        from { opacity: 0; transform: translateY(-8px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .notice-message-preview {
        max-width: 520px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .notice-target-help {
        color: #94a3b8;
        font-size: 12px;
        margin-top: 5px;
        display: block;
    }
</style>

<div class="grid grid-3">
    <div class="card metric-card">
        <div class="metric-icon">📣</div>
        <div class="metric-label">Avisos registrados</div>
        <div class="metric-value">{{ $notificationsList->count() }}</div>
        <div class="metric-help">Últimos avisos operativos.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">✅</div>
        <div class="metric-label">Activos</div>
        <div class="metric-value">{{ $notificationsList->filter(fn ($n) => $getNoticeStatus($n) === 1)->count() }}</div>
        <div class="metric-help">Visibles para los usuarios.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">⛔</div>
        <div class="metric-label">Inactivos</div>
        <div class="metric-value">{{ $notificationsList->filter(fn ($n) => $getNoticeStatus($n) !== 1)->count() }}</div>
        <div class="metric-help">Avisos desactivados.</div>
    </div>
</div>

<div class="card notice-production-toolbar">
    <div class="notice-toolbar-inner">
        <div>
            <h2 class="notice-toolbar-title">Avisos</h2>
            <div class="notice-toolbar-subtitle">
                Publicación de avisos operativos. El formulario queda oculto hasta iniciar una nueva publicación.
            </div>
        </div>

        <button
            type="button"
            class="btn btn-primary"
            id="toggleNoticeCreateForm"
            aria-controls="noticeCreatePanel"
            aria-expanded="{{ $openNoticeForm ? 'true' : 'false' }}"
        >
            {{ $openNoticeForm ? 'Ocultar formulario' : 'Publicar nuevo aviso' }}
        </button>
    </div>
</div>

<div class="card notice-form-panel" id="noticeCreatePanel" @if(!$openNoticeForm) hidden @endif>
    <div class="card-header">
        <div>
            <h2 class="card-title">{{ $isEditing ? 'Editar aviso' : 'Publicar nuevo aviso' }}</h2>
            <p class="card-subtitle">
                Los avisos publicados por administración se muestran para los usuarios según el destino seleccionado.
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
                    <label>Título</label>
                    <input
                        type="text"
                        name="titulo"
                        value="{{ old('titulo', $editing->titulo ?? '') }}"
                        maxlength="120"
                        placeholder="Ej.: Mantenimiento programado"
                    >
                    @error('titulo')
                        <small style="color:#fca5a5;">{{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label>Tipo</label>
                    <select name="tipo">
                        <option value="general" @selected(old('tipo', $editing->tipo ?? 'general') === 'general')>General</option>
                        <option value="operativo" @selected(old('tipo', $editing->tipo ?? '') === 'operativo')>Operativo</option>
                        <option value="mantenimiento" @selected(old('tipo', $editing->tipo ?? '') === 'mantenimiento')>Mantenimiento</option>
                        <option value="critico" @selected(old('tipo', $editing->tipo ?? '') === 'critico')>Crítico</option>
                    </select>
                    @error('tipo')
                        <small style="color:#fca5a5;">{{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label>Destino</label>
                    <select name="target">
                        <option value="0" @selected((string) old('target', $editing->target ?? 0) === '0')>Todos los usuarios</option>
                        @foreach($rolesList as $role)
                            <option value="{{ $role->id_cargo }}" @selected((string) old('target', $editing->target ?? '') === (string) $role->id_cargo)>
                                Cargo: {{ $role->nom_cargo }}
                            </option>
                        @endforeach
                    </select>
                    <span class="notice-target-help">Internamente, destino 0 significa “todos”.</span>
                    @error('target')
                        <small style="color:#fca5a5;">{{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label>Vigente hasta</label>
                    <input
                        type="date"
                        name="date_end"
                        value="{{ old('date_end', isset($editing->date_end) ? \Carbon\Carbon::parse($editing->date_end)->format('Y-m-d') : now()->addDays(7)->format('Y-m-d')) }}"
                        required
                    >
                    @error('date_end')
                        <small style="color:#fca5a5;">{{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label>Estado</label>
                    <select name="status_not">
                        <option value="1" @selected((string) old('status_not', $editing->status_not ?? 1) === '1')>Activo</option>
                        <option value="0" @selected((string) old('status_not', $editing->status_not ?? 1) === '0')>Inactivo</option>
                    </select>
                    @error('status_not')
                        <small style="color:#fca5a5;">{{ $message }}</small>
                    @enderror
                </div>
            </div>

            <div class="field" style="margin-top:14px;">
                <label>Mensaje del aviso</label>
                <textarea
                    name="msg"
                    rows="5"
                    maxlength="2000"
                    required
                    placeholder="Escriba el contenido del aviso"
                >{{ old('msg', $editing->msg ?? '') }}</textarea>
                @error('msg')
                    <small style="color:#fca5a5;">{{ $message }}</small>
                @enderror
            </div>

            <div class="inline-actions" style="margin-top:18px;">
                <button class="btn btn-primary" type="submit">
                    {{ $isEditing ? 'Actualizar aviso' : 'Publicar aviso' }}
                </button>

                <button class="btn" type="button" id="cancelNoticeCreateForm">
                    Ocultar
                </button>

                @if($isEditing)
                    <a class="btn" href="{{ route('notifications.index') }}">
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
            <h2 class="card-title">Avisos publicados</h2>
            <p class="card-subtitle">Listado operativo de avisos y notificaciones internas.</p>
        </div>
    </div>

    <div class="card-body">
        @if($notificationsList->isEmpty())
            <div class="empty">No hay avisos publicados.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Título</th>
                            <th>Mensaje</th>
                            <th>Tipo</th>
                            <th>Destino</th>
                            <th>Creación</th>
                            <th>Vigente hasta</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($notificationsList as $notice)
                            @php
                                $noticeId = $getNoticeId($notice);
                                $target = (int) ($notice->target ?? 0);
                                $targetLabel = $target === 0
                                    ? 'Todos'
                                    : ('Cargo #' . $target);

                                if ($target !== 0) {
                                    $roleMatch = $rolesList->firstWhere('id_cargo', $target);
                                    if ($roleMatch) {
                                        $targetLabel = 'Cargo: ' . $roleMatch->nom_cargo;
                                    }
                                }
                            @endphp

                            <tr>
                                <td><strong>{{ $getNoticeTitle($notice) }}</strong></td>
                                <td>
                                    <div class="notice-message-preview">
                                        {{ $getNoticeMessage($notice) }}
                                    </div>
                                </td>
                                <td>{{ $getNoticeType($notice) }}</td>
                                <td>{{ $targetLabel }}</td>
                                <td>{{ $getNoticeDate($notice, 'date_create') }}</td>
                                <td>{{ $getNoticeDate($notice, 'date_end') }}</td>
                                <td>
                                    @if($getNoticeStatus($notice) === 1)
                                        <span class="badge badge-green">Activo</span>
                                    @else
                                        <span class="badge badge-gray">Inactivo</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="inline-actions">
                                        @if($noticeId)
                                            <a class="btn" href="{{ route('notifications.edit', $notice) }}">
                                                Editar
                                            </a>

                                            @if($getNoticeStatus($notice) === 1)
                                                <form
                                                    method="POST"
                                                    action="{{ route('notifications.destroy', $notice) }}"
                                                    onsubmit="return confirm('¿Confirma desactivar este aviso?')"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn btn-red" type="submit">
                                                        Desactivar
                                                    </button>
                                                </form>
                                            @endif
                                        @else
                                            -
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
    const panel = document.getElementById('noticeCreatePanel');
    const toggle = document.getElementById('toggleNoticeCreateForm');
    const cancel = document.getElementById('cancelNoticeCreateForm');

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
            toggle.textContent = 'Publicar nuevo aviso';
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
