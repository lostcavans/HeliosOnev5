@extends('layouts.app')

@section('title', 'Actividades operativas')
@section('module', 'Operación')

@section('content')
@php
    $activeMissions = collect($activeMissions ?? []);
    $closedMissions = collect($closedMissions ?? []);
    $freeGroups = collect($freeGroups ?? []);
    $activityMapMissions = collect($mapMissions ?? [])->values()->all();
    $mapStats = $mapStats ?? [
        'total_loaded' => 0,
        'with_location' => 0,
        'without_location' => 0,
        'active_with_location' => 0,
        'month_with_location' => 0,
        'closed_month_with_location' => 0,
    ];
    $mapMonthLabel = $mapMonthLabel ?? now()->format('m/Y');
@endphp

<div class="grid grid-3">
    <div class="card metric-card">
        <div class="metric-icon">🚨</div>
        <div class="metric-label">En curso</div>
        <div class="metric-value">{{ $activeMissions->count() }}</div>
        <div class="metric-help">Misiones activas registradas.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">🏁</div>
        <div class="metric-label">Concluidas</div>
        <div class="metric-value">{{ $closedMissions->count() }}</div>
        <div class="metric-help">Últimas misiones cerradas.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">🟢</div>
        <div class="metric-label">Grupos libres</div>
        <div class="metric-value">{{ $freeGroups->count() }}</div>
        <div class="metric-help">Grupos sin misión activa.</div>
    </div>
</div>

<div class="grid grid-2" style="margin-top:18px;">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Misiones activas</h2>
                <p class="card-subtitle">Detectadas con la misma regla del dashboard: <strong>stat_mis = 1</strong>.</p>
            </div>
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
                                <th>Misión</th>
                                <th>Tipo</th>
                                <th>Grupo</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($activeMissions as $mission)
                                <tr>
                                    <td><strong>{{ $mission->cod_mis ?? '-' }}</strong></td>
                                    <td>{{ $mission->nom_mis ?? '-' }}</td>
                                    <td>{{ $mission->tipo_mis ?? '-' }}</td>
                                    <td>{{ $mission->grupo_nombre ?? '-' }}</td>
                                    <td><span class="badge badge-red">En curso</span></td>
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
                <h2 class="card-title">Grupos libres</h2>
                <p class="card-subtitle">Disponibles para nueva asignación. Use la flecha para ver u ocultar integrantes.</p>
            </div>
        </div>

        <div class="card-body">
            @if($freeGroups->isEmpty())
                <div class="empty">No hay grupos libres disponibles.</div>
            @else
                <div class="activity-free-groups">
                    @foreach($freeGroups as $group)
                        <div class="activity-group-card">
                            <div class="activity-group-head">
                                <div>
                                    <strong>{{ $group->nom_grup ?? '-' }}</strong>
                                    <div class="activity-group-meta">
                                        {{ $group->members_count ?? 0 }} integrante(s) activo(s)
                                    </div>
                                </div>

                                <div class="inline-actions">
                                    <span class="badge badge-green">Libre</span>
                                    <button
                                        type="button"
                                        class="btn btn-sm js-toggle-members"
                                        data-target="members-{{ $group->id_grupo }}"
                                        aria-expanded="false"
                                        title="Mostrar/Ocultar integrantes"
                                    >
                                        ▼
                                    </button>
                                </div>
                            </div>

                            <div id="members-{{ $group->id_grupo }}" class="activity-members" hidden>
                                @if(($group->members_count ?? 0) <= 0)
                                    <div class="empty" style="margin-top:10px;">Este grupo no tiene integrantes activos.</div>
                                @else
                                    <ul class="activity-member-list">
                                        @foreach($group->members as $member)
                                            @php
                                                $memberName = trim((string)(($member->nom_user ?? '') . ' ' . ($member->apel_user ?? '')));
                                                $memberName = $memberName !== '' ? $memberName : ('Usuario #' . ($member->id_user ?? '-'));
                                            @endphp
                                            <li>
                                                <span>
                                                    <strong>{{ $memberName }}</strong>
                                                    <small>
                                                        {{ $member->rango ?? $member->nom_cargo ?? 'Sin cargo' }}
                                                        @if(!empty($member->matricula))
                                                            · Mat. {{ $member->matricula }}
                                                        @endif
                                                    </small>
                                                </span>
                                                @if(!empty($member->especialidad))
                                                    <span class="badge">{{ $member->especialidad }}</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<div class="card" style="margin-top:18px;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Mapa de actividades</h2>
            <p class="card-subtitle">
                Mismo comportamiento del mapa operacional del dashboard. Por defecto muestra misiones activas.
            </p>
        </div>
    </div>

    <div class="card-body">
        <div class="inline-actions" style="margin-bottom:12px; gap:8px; flex-wrap:wrap;">
            <button type="button" class="btn btn-primary js-activity-map-filter" data-filter="active">
                🟠 Misiones activas
            </button>

            <button type="button" class="btn js-activity-map-filter" data-filter="month">
                Todas las misiones del mes {{ $mapMonthLabel }}
            </button>

            <button type="button" class="btn js-activity-map-filter" data-filter="closed">
                ✅ Misiones concluidas del mes
            </button>
        </div>

        <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;margin-bottom:12px;color:#94a3b8;font-size:13px;">
            <span><strong style="color:#fb923c;">●</strong> En curso</span>
            <span><strong style="color:#22c55e;">✓</strong> Concluida</span>
            <span id="activityMapCounter">Cargando mapa...</span>
            @if(($mapStats['without_location'] ?? 0) > 0)
                <span style="color:#fbbf24;">
                    {{ $mapStats['without_location'] }} misión(es) no aparecen porque no tienen latitud/longitud.
                </span>
            @endif
        </div>

        <div id="activityMap" class="map-box" style="min-height:430px;">
            <div class="map-placeholder">Mapa de actividades.</div>
        </div>
    </div>
</div>
@endsection

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    .activity-free-groups {
        display: grid;
        gap: 10px;
    }

    .activity-group-card {
        border: 1px solid rgba(148, 163, 184, .18);
        border-radius: 16px;
        padding: 12px;
        background: rgba(15, 23, 42, .35);
    }

    .activity-group-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
    }

    .activity-group-meta {
        color: #94a3b8;
        font-size: 12px;
        margin-top: 3px;
    }

    .activity-members {
        margin-top: 12px;
        border-top: 1px solid rgba(148, 163, 184, .18);
        padding-top: 10px;
    }

    .activity-member-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: grid;
        gap: 8px;
    }

    .activity-member-list li {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        border-radius: 12px;
        padding: 9px 10px;
        background: rgba(2, 6, 23, .26);
    }

    .activity-member-list small {
        display: block;
        color: #94a3b8;
        margin-top: 2px;
    }

    .js-toggle-members {
        min-width: 38px;
        padding-left: 10px;
        padding-right: 10px;
        transition: transform .15s ease;
    }

    .js-toggle-members.is-open {
        transform: rotate(180deg);
    }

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
    document.querySelectorAll('.js-toggle-members').forEach(function (button) {
        button.addEventListener('click', function () {
            const targetId = button.dataset.target;
            const panel = document.getElementById(targetId);

            if (!panel) {
                return;
            }

            const isHidden = panel.hasAttribute('hidden');

            if (isHidden) {
                panel.removeAttribute('hidden');
                button.classList.add('is-open');
                button.setAttribute('aria-expanded', 'true');
            } else {
                panel.setAttribute('hidden', 'hidden');
                button.classList.remove('is-open');
                button.setAttribute('aria-expanded', 'false');
            }
        });
    });

    const el = document.getElementById('activityMap');
    const counter = document.getElementById('activityMapCounter');
    const filterButtons = Array.from(document.querySelectorAll('.js-activity-map-filter'));

    if (!el) {
        return;
    }

    if (typeof L === 'undefined') {
        el.innerHTML = '<div class="map-placeholder">Leaflet no se cargó. Verifique conexión o bloqueo del CDN.</div>';
        if (counter) counter.textContent = 'Mapa no disponible.';
        return;
    }

    const missions = {!! json_encode($activityMapMissions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!};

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
            map.setView([-16.489689, -68.119293], 12);
            setTimeout(function () {
                map.invalidateSize(true);
            }, 100);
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
