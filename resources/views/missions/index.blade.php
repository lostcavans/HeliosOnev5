
@extends('layouts.app')

@section('title', 'Módulo de misiones')
@section('module', 'Operación')

@section('content')
@php
    $missionsPaginator = null;

    if (isset($missions) && $missions instanceof \Illuminate\Contracts\Pagination\Paginator) {
        $missionsPaginator = $missions;
        $missionsList = collect($missions->items());
    } elseif (isset($missions) && $missions instanceof \Illuminate\Support\Collection) {
        $missionsList = $missions;
    } elseif (isset($missions) && is_array($missions)) {
        $missionsList = collect($missions);
    } else {
        $missionsList = collect();
    }

    if (isset($freeGroups) && $freeGroups instanceof \Illuminate\Support\Collection) {
        $freeGroupsList = $freeGroups;
    } elseif (isset($freeGroups) && is_array($freeGroups)) {
        $freeGroupsList = collect($freeGroups);
    } elseif (isset($groups) && $groups instanceof \Illuminate\Support\Collection) {
        $freeGroupsList = $groups;
    } elseif (isset($groups) && is_array($groups)) {
        $freeGroupsList = collect($groups);
    } else {
        $freeGroupsList = collect();
    }

    $openMissionForm = $errors->any()
        || old('cod_mis')
        || old('nom_mis')
        || old('des_mis')
        || old('id_grupo');

    $activeCount = $missionsList->filter(fn ($m) => is_object($m) && (int)($m->stat_mis ?? 0) === 1)->count();
@endphp

<style>
    .mission-header-card {
        margin-top: 18px;
        padding: 20px 22px !important;
        overflow: visible !important;
        border-radius: 22px;
        box-sizing: border-box;
    }

    .mission-header-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        min-height: 54px;
    }

    .mission-header-title {
        margin: 0 !important;
        padding: 0 0 2px 2px !important;
        line-height: 1.25 !important;
        color: #f8fafc;
        font-size: 22px;
        font-weight: 950;
    }

    .mission-header-subtitle {
        margin-top: 5px;
        padding-left: 2px;
        color: #94a3b8;
        line-height: 1.45;
        font-size: 13px;
    }

    .mission-form-panel[hidden] {
        display: none !important;
    }

    .mission-form-panel {
        margin-top: 18px;
        animation: missionFormIn .18s ease-out;
    }

    @keyframes missionFormIn {
        from { opacity: 0; transform: translateY(-8px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .mission-real-map-wrap {
        margin-top: 18px;
        border-radius: 22px;
        overflow: hidden;
        border: 1px solid rgba(148, 163, 184, .22);
        background: #e5e7eb;
        height: 430px;
        width: 100%;
        position: relative;
    }

    #missionRealMap {
        width: 100% !important;
        height: 430px !important;
        min-height: 430px !important;
        background: #e5e7eb !important;
        display: block;
    }

    #missionRealMap .leaflet-container,
    .leaflet-container {
        background: #e5e7eb !important;
    }

    .leaflet-tile,
    .leaflet-tile-container img {
        max-width: none !important;
        max-height: none !important;
    }

    .mission-map-help {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 10px;
        color: #94a3b8;
        font-size: 12px;
    }

    .mission-map-help strong {
        color: #e5e7eb;
    }

    .mission-map-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-top: 10px;
    }
</style>

<div class="grid grid-3">
    <div class="card metric-card">
        <div class="metric-icon">🎯</div>
        <div class="metric-label">Misiones registradas</div>
        <div class="metric-value">{{ $missionsPaginator ? $missionsPaginator->total() : $missionsList->count() }}</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">🚨</div>
        <div class="metric-label">Misiones activas</div>
        <div class="metric-value">{{ $activeCount }}</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">👥</div>
        <div class="metric-label">Grupos disponibles</div>
        <div class="metric-value">{{ $freeGroupsList->count() }}</div>
    </div>
</div>

<div class="card mission-header-card">
    <div class="mission-header-inner">
        <div>
            <h2 class="mission-header-title">Módulo de misiones</h2>
            <div class="mission-header-subtitle">
                Vista operativa lista para producción. El formulario queda oculto hasta iniciar un nuevo registro.
            </div>
        </div>

        <button
            type="button"
            class="btn btn-primary"
            id="toggleMissionCreateForm"
            aria-controls="missionCreatePanel"
            aria-expanded="{{ $openMissionForm ? 'true' : 'false' }}"
        >
            {{ $openMissionForm ? 'Ocultar formulario' : 'Nueva misión' }}
        </button>
    </div>
</div>

<div class="card mission-form-panel" id="missionCreatePanel" @if(!$openMissionForm) hidden @endif>
    <div class="card-header">
        <div>
            <h2 class="card-title">Nueva misión</h2>
            <p class="card-subtitle">
                Seleccione el grupo disponible y marque la ubicación real en el mapa.
            </p>
        </div>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ \Illuminate\Support\Facades\Route::has('missions.store') ? route('missions.store') : '#' }}">
            @csrf

            <div class="form-grid">
                <div class="field">
                    <label>Tipo de misión</label>
                    <select name="tipo_mis" required>
                        <option value="incendio" @selected(old('tipo_mis') === 'incendio')>Incendio</option>
                        <option value="rescate" @selected(old('tipo_mis') === 'rescate')>Rescate</option>
                        <option value="busqueda" @selected(old('tipo_mis') === 'busqueda')>Búsqueda</option>
                        <option value="evacuacion" @selected(old('tipo_mis') === 'evacuacion')>Evacuación</option>
                        <option value="medica" @selected(old('tipo_mis') === 'medica')>Asistencia médica</option>
                        <option value="entrenamiento" @selected(old('tipo_mis') === 'entrenamiento')>Entrenamiento</option>
                        <option value="otra" @selected(old('tipo_mis', 'otra') === 'otra')>Otra</option>
                    </select>
                </div>

                <div class="field">
                    <label>Prioridad</label>
                    <select name="nivel_mis" required>
                        <option value="baja" @selected(old('nivel_mis') === 'baja')>Baja</option>
                        <option value="media" @selected(old('nivel_mis', 'media') === 'media')>Media</option>
                        <option value="alta" @selected(old('nivel_mis') === 'alta')>Alta</option>
                        <option value="critica" @selected(old('nivel_mis') === 'critica')>Crítica</option>
                    </select>
                </div>

                <div class="field">
                    <label>Grupo disponible</label>
                    <select name="id_grupo" required>
                        <option value="">Seleccione un grupo</option>
                        @forelse($freeGroupsList as $group)
                            @if(is_object($group))
                                <option value="{{ $group->id_grupo }}" @selected((string) old('id_grupo') === (string) $group->id_grupo)>
                                    {{ $group->nom_grup }}
                                </option>
                            @endif
                        @empty
                            <option value="" disabled>No hay grupos disponibles</option>
                        @endforelse
                    </select>

                    @if($freeGroupsList->isEmpty())
                        <small style="color:#fca5a5;">Todos los grupos activos están asignados a misiones activas.</small>
                    @endif
                </div>

                <div class="field">
                    <label>Nombre de misión opcional</label>
                    <input name="nom_mis" value="{{ old('nom_mis') }}" maxlength="100" placeholder="Si se deja vacío, usa el código">
                </div>

                <div class="field">
                    <label>Latitud</label>
                    <input name="ubicacion_lat" id="missionLat" value="{{ old('ubicacion_lat') }}" placeholder="Ej.: -16.489689">
                </div>

                <div class="field">
                    <label>Longitud</label>
                    <input name="ubicacion_lng" id="missionLng" value="{{ old('ubicacion_lng') }}" placeholder="Ej.: -68.119293">
                </div>
            </div>

            <div class="field" style="margin-top:14px;">
                <label>Descripción</label>
                <textarea name="des_mis" rows="4" required>{{ old('des_mis') }}</textarea>
            </div>

            <div class="mission-real-map-wrap">
                <div id="missionRealMap"></div>
            </div>

            <div class="mission-map-help">
                <span>Haga clic en el mapa real para marcar la ubicación de la misión.</span>
                <span>Coordenadas: <strong id="missionLocationText">Sin punto marcado</strong></span>
            </div>

            <div class="mission-map-actions">
                <button class="btn" type="button" id="btnCenterMissionLocation">
                    Centrar La Paz
                </button>

                <button class="btn" type="button" id="btnUseLaPazLocation">
                    Usar centro de La Paz
                </button>

                <button class="btn" type="button" id="btnClearMissionLocation">
                    Limpiar ubicación
                </button>
            </div>

            <div class="inline-actions" style="margin-top:18px;">
                <button class="btn btn-primary" type="submit" @disabled($freeGroupsList->isEmpty())>
                    Registrar misión
                </button>

                <button class="btn" type="button" id="cancelMissionCreateForm">
                    Ocultar
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card" style="margin-top:18px;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Misiones registradas</h2>
            <p class="card-subtitle">Historial operativo.</p>
        </div>
    </div>

    <div class="card-body">
        @if($missionsList->isEmpty())
            <div class="empty">No hay misiones registradas.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Tipo</th>
                            <th>Prioridad</th>
                            <th>Grupo</th>
                            <th>Fecha</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($missionsList as $mission)
                            @continue(!is_object($mission))

                            <tr>
                                <td><strong>{{ $mission->cod_mis ?? '-' }}</strong></td>
                                <td>{{ $mission->nom_mis ?? '-' }}</td>
                                <td>{{ $mission->tipo_texto ?? $mission->tipo_mis ?? '-' }}</td>
                                <td>{{ $mission->prioridad_texto ?? $mission->nivel_mis ?? '-' }}</td>
                                <td>{{ $mission->group->nom_grup ?? $mission->grupo->nom_grup ?? '-' }}</td>
                                <td>
                                    @if(!empty($mission->fec_mis) && is_object($mission->fec_mis))
                                        {{ $mission->fec_mis->format('d/m/Y H:i') }}
                                    @else
                                        {{ $mission->fec_mis ?? '-' }}
                                    @endif
                                </td>
                                <td>
                                    @if((int) ($mission->stat_mis ?? 0) === 1)
                                        <span class="badge badge-red">Activa</span>
                                    @else
                                        <span class="badge badge-green">Concluida</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="inline-actions">
                                        @if(\Illuminate\Support\Facades\Route::has('missions.show'))
                                            <a class="btn" href="{{ route('missions.show', $mission) }}">Ver</a>
                                        @endif

                                        @if((int) ($mission->stat_mis ?? 0) === 1 && \Illuminate\Support\Facades\Route::has('missions.close'))
                                            <form method="POST" action="{{ route('missions.close', $mission) }}" onsubmit="return confirm('¿Confirma finalizar esta misión?')">
                                                @csrf
                                                <button class="btn btn-blue" type="submit">Finalizar</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($missionsPaginator && method_exists($missionsPaginator, 'links'))
                <div style="margin-top:18px;">
                    {{ $missionsPaginator->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    const panel = document.getElementById('missionCreatePanel');
    const toggle = document.getElementById('toggleMissionCreateForm');
    const cancel = document.getElementById('cancelMissionCreateForm');

    const latInput = document.getElementById('missionLat');
    const lngInput = document.getElementById('missionLng');
    const locationText = document.getElementById('missionLocationText');
    const centerButton = document.getElementById('btnCenterMissionLocation');
    const useLaPazButton = document.getElementById('btnUseLaPazLocation');
    const clearButton = document.getElementById('btnClearMissionLocation');

    const laPaz = [-16.489689, -68.119293];

    let map = null;
    let marker = null;
    let initialized = false;

    function setOpen(open) {
        if (!panel || !toggle) {
            return;
        }

        if (open) {
            panel.removeAttribute('hidden');
            toggle.setAttribute('aria-expanded', 'true');
            toggle.textContent = 'Ocultar formulario';

            setTimeout(function () {
                panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                initMissionMap();
                resizeMissionMap();
            }, 180);
        } else {
            panel.setAttribute('hidden', 'hidden');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.textContent = 'Nueva misión';
        }
    }

    toggle?.addEventListener('click', function () {
        setOpen(panel.hasAttribute('hidden'));
    });

    cancel?.addEventListener('click', function () {
        setOpen(false);
    });

    function resizeMissionMap() {
        if (!map) {
            return;
        }

        requestAnimationFrame(function () {
            map.invalidateSize(true);
        });

        setTimeout(function () { map.invalidateSize(true); }, 200);
        setTimeout(function () { map.invalidateSize(true); }, 600);
        setTimeout(function () { map.invalidateSize(true); }, 1200);
    }

    function initMissionMap() {
        if (initialized || typeof L === 'undefined') {
            resizeMissionMap();
            return;
        }

        const el = document.getElementById('missionRealMap');
        if (!el || panel?.hasAttribute('hidden')) {
            return;
        }

        initialized = true;

        map = L.map(el, {
            minZoom: 12,
            maxZoom: 18,
            zoomControl: true,
            preferCanvas: true
        }).setView(laPaz, 13);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            minZoom: 12,
            maxZoom: 18,
            maxNativeZoom: 19,
            keepBuffer: 6,
            updateWhenIdle: false,
            updateWhenZooming: true,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        map.on('click', function (event) {
            setLocation(event.latlng.lat, event.latlng.lng, true);
        });

        const initialLat = parseFloat(latInput?.value || '');
        const initialLng = parseFloat(lngInput?.value || '');

        if (Number.isFinite(initialLat) && Number.isFinite(initialLng)) {
            setLocation(initialLat, initialLng, false);
            map.setView([initialLat, initialLng], 15);
        }

        resizeMissionMap();
    }

    function setLocation(lat, lng, moveMap) {
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
            return;
        }

        if (!marker && map) {
            marker = L.marker([lat, lng], {
                draggable: true
            }).addTo(map);

            marker.on('dragend', function () {
                const point = marker.getLatLng();
                setLocation(point.lat, point.lng, false);
            });
        } else if (marker) {
            marker.setLatLng([lat, lng]);
        }

        if (latInput) {
            latInput.value = Number(lat).toFixed(8);
        }

        if (lngInput) {
            lngInput.value = Number(lng).toFixed(8);
        }

        if (locationText) {
            locationText.textContent = Number(lat).toFixed(6) + ', ' + Number(lng).toFixed(6);
        }

        if (moveMap && map) {
            map.setView([lat, lng], 15);
            resizeMissionMap();
        }
    }

    function clearLocation() {
        if (marker && map) {
            map.removeLayer(marker);
            marker = null;
        }

        if (latInput) {
            latInput.value = '';
        }

        if (lngInput) {
            lngInput.value = '';
        }

        if (locationText) {
            locationText.textContent = 'Sin punto marcado';
        }
    }

    centerButton?.addEventListener('click', function () {
        initMissionMap();
        if (map) {
            map.setView(laPaz, 13);
            resizeMissionMap();
        }
    });

    useLaPazButton?.addEventListener('click', function () {
        initMissionMap();
        setLocation(laPaz[0], laPaz[1], true);
    });

    clearButton?.addEventListener('click', clearLocation);

    window.addEventListener('resize', resizeMissionMap);

    if (panel && !panel.hasAttribute('hidden')) {
        setTimeout(function () {
            initMissionMap();
            resizeMissionMap();
        }, 300);
    }
})();
</script>
@endpush
