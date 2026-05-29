@extends('layouts.app')

@section('title', 'Dashboard de actividades')
@section('module', 'Operación')

@section('content')
@php
    $activeMissions = collect($activeMissions ?? []);
    $closedMissions = collect($closedMissions ?? []);
    $freeGroups = collect($freeGroups ?? []);
    $alerts = collect($alerts ?? []);
    $alertsDate = $alertsDate ?? now()->format('d/m/Y');

    $dashboardMapMissions = collect($dashboardMapMissions ?? [])->values()->all();
    $dashboardMapStats = $dashboardMapStats ?? [
        'total_loaded' => 0,
        'with_location' => 0,
        'without_location' => 0,
        'active_with_location' => 0,
        'month_with_location' => 0,
        'closed_month_with_location' => 0,
    ];
    $mapMonthLabel = $mapMonthLabel ?? now()->format('m/Y');
@endphp

<div class="grid grid-4">
    <div class="card metric-card">
        <div class="metric-icon">🚒</div>
        <div class="metric-label">Misiones activas</div>
        <div class="metric-value">{{ $activeMissions->count() }}</div>
        <div class="metric-help">Operaciones en curso.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">✅</div>
        <div class="metric-label">Misiones concluidas</div>
        <div class="metric-value">{{ $closedMissions->count() }}</div>
        <div class="metric-help">Últimos registros cerrados.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">🧩</div>
        <div class="metric-label">Grupos libres</div>
        <div class="metric-value">{{ $freeGroups->count() }}</div>
        <div class="metric-help">Disponibles para asignación.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">⚠️</div>
        <div class="metric-label">Alertas críticas hoy</div>
        <div class="metric-value">{{ $alerts->count() }}</div>
        <div class="metric-help">Alertas críticas de salud del día.</div>
    </div>
</div>

<div class="grid grid-2" style="margin-top:18px;">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Misiones activas</h2>
                <p class="card-subtitle">Operaciones que deben estar bajo seguimiento.</p>
            </div>

            @if(\Illuminate\Support\Facades\Route::has('missions.index'))
                <a class="btn btn-primary" href="{{ route('missions.index') }}">Ver misiones</a>
            @endif
        </div>

        <div class="card-body">
            @if($activeMissions->isEmpty())
                <div class="empty">No hay misiones activas.</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Tipo</th>
                                <th>Prioridad</th>
                                <th>Grupo</th>
                                <th>Inicio</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($activeMissions as $mission)
                                <tr>
                                    <td><strong>{{ $mission->cod_mis ?? '-' }}</strong></td>
                                    <td>{{ $mission->tipo_texto ?? $mission->tipo_mis ?? '-' }}</td>
                                    <td>
                                        <span class="badge badge-red">
                                            {{ $mission->prioridad_texto ?? $mission->nivel_mis ?? '-' }}
                                        </span>
                                    </td>
                                    <td>{{ $mission->group->nom_grup ?? $mission->grupo->nom_grup ?? '-' }}</td>
                                    <td>
                                        @if(!empty($mission->fec_mis) && is_object($mission->fec_mis))
                                            {{ $mission->fec_mis->format('d/m/Y H:i') }}
                                        @else
                                            {{ $mission->fec_mis ?? '-' }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Alertas críticas de salud del día</h2>
                <p class="card-subtitle">Solo se muestran registros críticos generados hoy: {{ $alertsDate }}.</p>
            </div>
        </div>

        <div class="card-body">
            @if($alerts->isEmpty())
                <div class="empty">Sin alertas críticas de salud registradas hoy.</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Usuario</th>
                                <th>Grupo / Misión</th>
                                <th>Predicción crítica</th>
                                <th>Probabilidad</th>
                                <th>Hora</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($alerts as $alert)
                                @php
                                    $userName = trim((string)($alert->user_name ?? ''));
                                    $userName = $userName !== '' ? $userName : ('ID ' . ($alert->id_user ?? '-'));

                                    $probability = isset($alert->probability)
                                        ? number_format((float) $alert->probability * 100, 2) . '%'
                                        : '-';

                                    $createdAt = $alert->created_at ?? null;

                                    try {
                                        $createdAtText = $createdAt ? \Carbon\Carbon::parse($createdAt)->format('H:i:s') : '-';
                                    } catch (\Throwable $e) {
                                        $createdAtText = $createdAt ?: '-';
                                    }
                                @endphp

                                <tr>
                                    <td>
                                        <strong>{{ $userName }}</strong>
                                        <br>
                                        <span style="color:#94a3b8;">ID {{ $alert->id_user ?? '-' }}</span>
                                    </td>
                                    <td>
                                        {{ $alert->group_name ?? 'Sin grupo' }}
                                        <br>
                                        <span style="color:#94a3b8;">
                                            {{ $alert->cod_mis ?? '' }}
                                            {{ !empty($alert->mission_name) ? '· ' . $alert->mission_name : 'Sin misión activa' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-red">
                                            {{ $alert->predicted_name ?? ('Código ' . ($alert->predicted_code ?? 'Crítico')) }}
                                        </span>
                                        <br>
                                        <span style="color:#94a3b8;">
                                            Código: {{ $alert->predicted_code ?? '-' }}
                                        </span>
                                    </td>
                                    <td>{{ $probability }}</td>
                                    <td>{{ $createdAtText }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="card" style="margin-top:18px;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Mapa operacional</h2>
            <p class="card-subtitle">
                Por defecto muestra todas las misiones activas con ubicación. También puede filtrar misiones del mes {{ $mapMonthLabel }}.
            </p>
        </div>
    </div>

    <div class="card-body">
        <div class="inline-actions" style="margin-bottom:12px; gap:8px; flex-wrap:wrap;">
            <button type="button" class="btn btn-primary js-dashboard-map-filter" data-filter="active">
                🟠 Misiones activas
            </button>

            <button type="button" class="btn js-dashboard-map-filter" data-filter="month">
                Todas las misiones del mes
            </button>

            <button type="button" class="btn js-dashboard-map-filter" data-filter="closed">
                ✅ Misiones concluidas del mes
            </button>
        </div>

        <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;margin-bottom:12px;color:#94a3b8;font-size:13px;">
            <span><strong style="color:#fb923c;">●</strong> En curso</span>
            <span><strong style="color:#22c55e;">✓</strong> Concluida</span>
            <span id="dashboardMapCounter">Cargando mapa...</span>
            @if(($dashboardMapStats['without_location'] ?? 0) > 0)
                <span style="color:#fbbf24;">
                    {{ $dashboardMapStats['without_location'] }} misión(es) no aparecen porque no tienen latitud/longitud.
                </span>
            @endif
        </div>

        <div id="dashboardMap" class="map-box" style="min-height:430px;">
            <div class="map-placeholder">
                El mapa se cargará si Leaflet está disponible. Las misiones con latitud/longitud aparecerán como marcadores.
            </div>
        </div>
    </div>
</div>
@endsection

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    .helios-mission-icon {
        background: transparent;
        border: none;
    }

    .mission-dot-orange {
        width: 18px;
        height: 18px;
        border-radius: 999px;
        background: #f97316;
        border: 3px solid #ffedd5;
        box-shadow: 0 0 0 5px rgba(249, 115, 22, .22), 0 8px 18px rgba(0,0,0,.35);
    }

    .mission-check-green {
        width: 24px;
        height: 24px;
        border-radius: 999px;
        background: #16a34a;
        color: #fff;
        border: 3px solid #dcfce7;
        box-shadow: 0 0 0 5px rgba(22, 163, 74, .20), 0 8px 18px rgba(0,0,0,.35);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        font-weight: 950;
        line-height: 1;
    }
</style>
@endpush

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    const el = document.getElementById('dashboardMap');
    const counter = document.getElementById('dashboardMapCounter');
    const filterButtons = Array.from(document.querySelectorAll('.js-dashboard-map-filter'));

    if (!el) {
        return;
    }

    if (typeof L === 'undefined') {
        el.innerHTML = '<div class="map-placeholder">Leaflet no se cargó. Verifique conexión o bloqueo del CDN.</div>';
        if (counter) counter.textContent = 'Mapa no disponible.';
        return;
    }

    const missions = {!! json_encode($dashboardMapMissions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!};

    el.innerHTML = '';

    const map = L.map(el).setView([-16.489689, -68.119293], 12);

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    const layer = L.layerGroup().addTo(map);

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function isValidLocation(mission) {
        return mission.lat !== null &&
            mission.lng !== null &&
            mission.lat !== '' &&
            mission.lng !== '' &&
            !Number.isNaN(Number(mission.lat)) &&
            !Number.isNaN(Number(mission.lng)) &&
            Number(mission.lat) !== 0 &&
            Number(mission.lng) !== 0;
    }

    function missionIcon(mission) {
        const active = Number(mission.status) === 1;

        if (active) {
            return L.divIcon({
                className: 'helios-mission-icon helios-mission-icon-active',
                html: '<div class="mission-dot-orange"></div>',
                iconSize: [24, 24],
                iconAnchor: [12, 12],
                popupAnchor: [0, -12]
            });
        }

        return L.divIcon({
            className: 'helios-mission-icon helios-mission-icon-closed',
            html: '<div class="mission-check-green">✓</div>',
            iconSize: [28, 28],
            iconAnchor: [14, 14],
            popupAnchor: [0, -14]
        });
    }

    function filterMissions(type) {
        const valid = missions.filter(isValidLocation);

        if (type === 'active') {
            return valid.filter(m => Number(m.status) === 1);
        }

        if (type === 'closed') {
            return valid.filter(m => Number(m.status) === 0 && Boolean(m.in_current_month));
        }

        return valid.filter(m => Boolean(m.in_current_month));
    }

    function setActiveButton(type) {
        filterButtons.forEach(button => {
            if (button.dataset.filter === type) {
                button.classList.add('btn-primary');
            } else {
                button.classList.remove('btn-primary');
            }
        });
    }

    function renderMap(type = 'active') {
        layer.clearLayers();
        setActiveButton(type);

        const selected = filterMissions(type);

        const label = type === 'active'
            ? 'misión(es) activas con ubicación'
            : (type === 'closed' ? 'misión(es) concluidas del mes con ubicación' : 'misión(es) del mes con ubicación');

        if (counter) {
            counter.textContent = selected.length + ' ' + label + '.';
        }

        if (!selected.length) {
            if (missions.length === 0) {
                el.classList.add('map-empty');
            }
            map.setView([-16.489689, -68.119293], 12);
            return;
        }

        selected.forEach(function (m) {
            const active = Number(m.status) === 1;

            const marker = L.marker([Number(m.lat), Number(m.lng)], {
                icon: missionIcon(m)
            });

            marker.bindPopup(
                '<div style="min-width:240px;">' +
                    '<strong>' + escapeHtml(m.code || '-') + '</strong><br>' +
                    '<span>' + escapeHtml(m.name || '-') + '</span><br>' +
                    '<hr style="border:none;border-top:1px solid #e5e7eb;margin:8px 0;">' +
                    '<strong>Estado:</strong> ' + (active ? '🟠 En curso' : '✅ Concluida') + '<br>' +
                    '<strong>Tipo:</strong> ' + escapeHtml(m.type || '-') + '<br>' +
                    '<strong>Nivel:</strong> ' + escapeHtml(m.level || '-') + '<br>' +
                    '<strong>Grupo:</strong> ' + escapeHtml(m.group || '-') + '<br>' +
                    '<strong>Inicio:</strong> ' + escapeHtml(m.started_at || '-') +
                    (!active && m.closed_at ? '<br><strong>Cierre:</strong> ' + escapeHtml(m.closed_at) : '') +
                '</div>'
            );

            marker.addTo(layer);
        });

        const bounds = L.latLngBounds(selected.map(function (m) {
            return [Number(m.lat), Number(m.lng)];
        }));

        map.fitBounds(bounds, {
            padding: [35, 35],
            maxZoom: 15
        });

        setTimeout(function () {
            map.invalidateSize(true);
        }, 100);
    }

    filterButtons.forEach(button => {
        button.addEventListener('click', function () {
            renderMap(button.dataset.filter || 'active');
        });
    });

    renderMap('active');

    setTimeout(function () {
        map.invalidateSize(true);
    }, 300);
})();
</script>
@endpush
