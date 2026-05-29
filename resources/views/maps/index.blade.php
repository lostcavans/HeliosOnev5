@extends('layouts.app')

@section('title', 'Mapa')
@section('module', 'Operaciones')

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<style>
    .map-filter-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 12px;
    }

    .helios-map-layout {
        display: grid;
        grid-template-columns: 1fr;
        gap: 18px;
    }

    .helios-map-box {
        height: min(72vh, 780px);
        min-height: 560px;
        border-radius: 24px;
        overflow: hidden;
        border: 1px solid rgba(255,255,255,.10);
        background: rgba(15,23,42,.55);
        position: relative;
    }

    #heliosMap {
        width: 100%;
        height: 100%;
        min-height: inherit;
        background: #0f172a;
    }

    .map-loading {
        position: absolute;
        z-index: 450;
        top: 16px;
        left: 50%;
        transform: translateX(-50%);
        display: none;
        padding: 10px 14px;
        border-radius: 999px;
        border: 1px solid rgba(255,255,255,.12);
        background: rgba(15,23,42,.88);
        color: #e5e7eb;
        font-size: 13px;
        font-weight: 800;
        box-shadow: 0 14px 30px rgba(0,0,0,.25);
    }

    .map-loading.is-visible {
        display: inline-flex;
    }

    .map-floating-summary {
        position: absolute;
        z-index: 430;
        right: 16px;
        top: 16px;
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        justify-content: flex-end;
        pointer-events: none;
    }

    .map-floating-summary .summary-pill {
        pointer-events: auto;
        padding: 10px 13px;
        border-radius: 16px;
        background: rgba(15, 23, 42, .88);
        border: 1px solid rgba(255,255,255,.11);
        box-shadow: 0 14px 30px rgba(0,0,0,.25);
        color: #e5e7eb;
        font-size: 12px;
        font-weight: 800;
    }

    .map-floating-summary .summary-pill strong {
        color: #fbbf24;
        font-size: 16px;
        margin-left: 4px;
    }

    .user-map-marker {
        width: 58px !important;
        height: 68px !important;
        margin-left: -29px !important;
        margin-top: -62px !important;
        position: relative;
    }

    .user-marker-pin {
        position: relative;
        width: 58px;
        height: 58px;
        border-radius: 50% 50% 50% 8px;
        transform: rotate(-45deg);
        background: linear-gradient(135deg, #991b1b, #f97316);
        box-shadow: 0 10px 22px rgba(0,0,0,.35);
        border: 2px solid rgba(255,255,255,.88);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .user-marker-avatar-wrap {
        transform: rotate(45deg);
        width: 46px;
        height: 46px;
        border-radius: 50%;
        overflow: hidden;
        background: rgba(15,23,42,.92);
        color: #fff;
        font-size: 12px;
        font-weight: 900;
        display: flex;
        align-items: center;
        justify-content: center;
        text-shadow: 0 2px 8px rgba(0,0,0,.45);
        position: relative;
    }

    .user-marker-avatar-wrap img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        z-index: 2;
    }

    .user-marker-avatar-wrap span {
        position: relative;
        z-index: 1;
    }

    .mission-marker {
        width: 38px !important;
        height: 38px !important;
        margin-left: -19px !important;
        margin-top: -19px !important;
        border-radius: 50%;
        display: grid;
        place-items: center;
        background: rgba(15,23,42,.92);
        border: 2px solid #facc15;
        color: #facc15;
        box-shadow: 0 10px 22px rgba(0,0,0,.32);
        font-size: 18px;
    }

    .mission-marker.closed {
        border-color: #22c55e;
        color: #22c55e;
    }

    .leaflet-popup-content-wrapper {
        background: #0f172a;
        color: #e5e7eb;
        border-radius: 16px;
        border: 1px solid rgba(255,255,255,.12);
    }

    .leaflet-popup-tip {
        background: #0f172a;
    }

    .popup-user {
        min-width: 220px;
        display: grid;
        gap: 8px;
    }

    .popup-user-head {
        display: flex;
        gap: 10px;
        align-items: center;
    }

    .popup-user-avatar {
        width: 48px;
        height: 48px;
        min-width: 48px;
        border-radius: 50%;
        overflow: hidden;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(15,23,42,.90);
        border: 2px solid #f97316;
        color: #fff;
        font-weight: 900;
        font-size: 13px;
        position: relative;
    }

    .popup-user-avatar img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        z-index: 2;
    }

    .popup-user-avatar span {
        position: relative;
        z-index: 1;
    }

    .map-note {
        color: #94a3b8;
        font-size: 12px;
        line-height: 1.45;
        margin: 10px 0 0;
    }

    @media (max-width: 1180px) {
        .map-filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 680px) {
        .map-filter-grid {
            grid-template-columns: 1fr;
        }

        .helios-map-box {
            min-height: 450px;
            height: 66vh;
        }

        .map-floating-summary {
            left: 12px;
            right: 12px;
            justify-content: center;
        }
    }
</style>
@endpush

@section('content')
@php
    $groups = collect($groups ?? []);
    $missions = collect($missions ?? []);
    $users = collect($users ?? []);
    $initialFilters = $initialFilters ?? [];
@endphp

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Mapa operativo</h2>
            <p class="card-subtitle">Ubicación ligera de usuarios y misiones activas. Centro inicial: La Paz, Bolivia.</p>
        </div>
    </div>

    <div class="card-body">
        <form id="mapFilters" class="map-filter-grid">
            <div class="field">
                <label>Grupo</label>
                <select name="group_id" id="filterGroup">
                    <option value="">Todos los grupos</option>
                    @foreach($groups as $group)
                        <option value="{{ $group->id_grupo }}" @selected((string)($initialFilters['group_id'] ?? '') === (string)$group->id_grupo)>
                            {{ $group->nom_grup }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>Usuario</label>
                <select name="user_id" id="filterUser">
                    <option value="">Todos los usuarios</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id_user }}" @selected((string)($initialFilters['user_id'] ?? '') === (string)$user->id_user)>
                            {{ $user->name }} — {{ $user->cargo }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>Misión</label>
                <select name="mission_id" id="filterMission">
                    <option value="">Todas las misiones activas</option>
                    @foreach($missions as $mission)
                        <option value="{{ $mission->id_mis }}" @selected((string)($initialFilters['mission_id'] ?? '') === (string)$mission->id_mis)>
                            {{ $mission->cod_mis ?? ('MIS-'.$mission->id_mis) }} — {{ $mission->tipo_mis ?? 'Misión' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>Estado de misión</label>
                <select name="mission_status" id="filterMissionStatus">
                    <option value="active" selected>En curso</option>
                </select>
            </div>

            <div class="field">
                <label>Límite de usuarios</label>
                <select name="limit" id="filterLimit">
                    <option value="80">80</option>
                    <option value="150" selected>150</option>
                    <option value="250">250</option>
                    <option value="300">300</option>
                </select>
            </div>
        </form>

        <div class="inline-actions" style="margin-top:14px;">
            <button class="btn btn-primary" type="button" id="btnRefreshMap">Actualizar mapa</button>
            <button class="btn" type="button" id="btnFitMap">Centrar puntos</button>
            <button class="btn" type="button" id="btnCenterLaPaz">Centrar La Paz</button>
        </div>

        <p class="map-note">
            El mapa carga solo la última ubicación GPS de cada usuario y se actualiza automáticamente cada 20 segundos.
        </p>
    </div>
</div>

<div class="helios-map-layout" style="margin-top:18px;">
    <div class="helios-map-box">
        <div id="mapLoading" class="map-loading">Cargando ubicaciones...</div>

        <div class="map-floating-summary">
            <div class="summary-pill">Usuarios <strong id="summaryUsers">0</strong></div>
            <div class="summary-pill">Misiones <strong id="summaryMissions">0</strong></div>
        </div>

        <div id="heliosMap"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

<script>
(function () {
    const endpoint = @json(route('maps.index'));
    const defaultCenter = [-16.489689, -68.119293];
    const defaultZoom = 13;

    const loading = document.getElementById('mapLoading');
    const summaryUsers = document.getElementById('summaryUsers');
    const summaryMissions = document.getElementById('summaryMissions');
    const filters = document.getElementById('mapFilters');
    const refreshButton = document.getElementById('btnRefreshMap');
    const fitButton = document.getElementById('btnFitMap');
    const centerButton = document.getElementById('btnCenterLaPaz');

    let map = null;
    let userLayer = null;
    let missionLayer = null;
    let bounds = [];
    let refreshTimer = null;
    let currentController = null;

    function initMap() {
        const mapElement = document.getElementById('heliosMap');

        if (!window.L) {
            mapElement.innerHTML = '<div class="empty" style="margin:20px;">No se pudo cargar Leaflet. Verifique conexión o copie Leaflet localmente.</div>';
            return false;
        }

        map = L.map('heliosMap', {
            preferCanvas: true,
            zoomControl: true,
            attributionControl: true
        }).setView(defaultCenter, defaultZoom);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap',
            updateWhenIdle: true,
            updateWhenZooming: false,
            keepBuffer: 2,
            crossOrigin: true
        }).addTo(map);

        userLayer = L.layerGroup().addTo(map);
        missionLayer = L.layerGroup().addTo(map);

        setTimeout(() => map.invalidateSize(true), 120);
        setTimeout(() => map.invalidateSize(true), 500);
        setTimeout(() => map.invalidateSize(true), 1200);
        window.addEventListener('resize', () => map.invalidateSize(true));

        return true;
    }

    function setLoading(state) {
        loading.classList.toggle('is-visible', Boolean(state));
    }

    function filterParams() {
        const params = new URLSearchParams(new FormData(filters));
        params.set('ajax', '1');
        return params;
    }

    async function loadMapData(fit = false) {
        if (!map) return;

        if (currentController) {
            currentController.abort();
        }

        currentController = new AbortController();
        setLoading(true);

        try {
            const response = await fetch(endpoint + '?' + filterParams().toString(), {
                headers: { 'Accept': 'application/json' },
                signal: currentController.signal
            });

            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }

            const payload = await response.json();
            renderPayload(payload, fit);
            scheduleRefresh(payload.refresh_seconds || 20);
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error(error);
            }
        } finally {
            setLoading(false);
            currentController = null;
            setTimeout(() => map.invalidateSize(true), 80);
        }
    }

    function renderPayload(payload, fit) {
        userLayer.clearLayers();
        missionLayer.clearLayers();
        bounds = [];

        const users = Array.isArray(payload.users) ? payload.users : [];
        const missions = Array.isArray(payload.missions) ? payload.missions : [];

        users.forEach(addUserMarker);
        missions.forEach(addMissionMarker);

        summaryUsers.textContent = users.length;
        summaryMissions.textContent = missions.length;

        if (fit) {
            fitMap();
        } else if (bounds.length === 0) {
            centerLaPaz();
        }

        setTimeout(() => map.invalidateSize(true), 100);
    }

    function addUserMarker(user) {
        if (!validPoint(user.lat, user.lng)) return;

        const icon = L.divIcon({
            className: 'user-map-marker',
            html: userIconHtml(user),
            iconSize: [58, 68],
            iconAnchor: [29, 62],
            popupAnchor: [0, -60]
        });

        const marker = L.marker([user.lat, user.lng], { icon }).addTo(userLayer);
        marker.bindPopup(userPopupHtml(user));
        bounds.push([Number(user.lat), Number(user.lng)]);
    }

    function addMissionMarker(mission) {
        if (!validPoint(mission.lat, mission.lng)) return;

        const closed = mission.status === 'closed';
        const icon = L.divIcon({
            className: 'mission-marker ' + (closed ? 'closed' : ''),
            html: closed ? '✓' : '🚨',
            iconSize: [38, 38],
            iconAnchor: [19, 19],
            popupAnchor: [0, -18]
        });

        const marker = L.marker([mission.lat, mission.lng], { icon }).addTo(missionLayer);
        marker.bindPopup(missionPopupHtml(mission));
        bounds.push([Number(mission.lat), Number(mission.lng)]);
    }

    function userIconHtml(user) {
        const initials = escapeHtml(user.initials || 'U');
        const photoUrl = user.photo_url ? escapeAttr(user.photo_url) : '';

        let image = '';

        if (photoUrl) {
            image = '<img src="' + photoUrl + '" alt="' + escapeAttr(user.name || 'Usuario') + '" loading="lazy" onerror="this.remove()">';
        }

        return '<div class="user-marker-pin">'
            + '<span class="user-marker-avatar-wrap">'
            + '<span>' + initials + '</span>'
            + image
            + '</span>'
            + '</div>';
    }

    function userPopupHtml(user) {
        const initials = escapeHtml(user.initials || 'U');
        const photoUrl = user.photo_url ? escapeAttr(user.photo_url) : '';

        let image = '';

        if (photoUrl) {
            image = '<img src="' + photoUrl + '" alt="' + escapeAttr(user.name || 'Usuario') + '" loading="lazy" onerror="this.remove()">';
        }

        return '<div class="popup-user">'
            + '<div class="popup-user-head">'
            + '<span class="popup-user-avatar"><span>' + initials + '</span>' + image + '</span>'
            + '<div><strong>' + escapeHtml(user.name || 'Usuario') + '</strong><br><span>' + escapeHtml(user.cargo || 'Funcionario') + '</span></div>'
            + '</div>'
            + '<div><strong>Último GPS:</strong> ' + escapeHtml(user.timestamp || '-') + '</div>'
            + '<div><strong>Lat/Lng:</strong> ' + formatCoord(user.lat) + ', ' + formatCoord(user.lng) + '</div>'
            + (user.speed !== null && user.speed !== undefined ? '<div><strong>Velocidad:</strong> ' + escapeHtml(String(user.speed)) + '</div>' : '')
            + '</div>';
    }

    function missionPopupHtml(mission) {
        return '<div class="popup-user">'
            + '<strong>' + escapeHtml(mission.code || 'Misión') + '</strong>'
            + '<div>' + escapeHtml(mission.name || '') + '</div>'
            + '<div><strong>Tipo:</strong> ' + escapeHtml(mission.type || '-') + '</div>'
            + '<div><strong>Prioridad:</strong> ' + escapeHtml(String(mission.priority || '-')) + '</div>'
            + '<div><strong>Estado:</strong> ' + escapeHtml(mission.status_label || '-') + '</div>'
            + '</div>';
    }

    function fitMap() {
        if (!map || !bounds.length) {
            centerLaPaz();
            return;
        }

        map.fitBounds(bounds, {
            padding: [42, 42],
            maxZoom: 16
        });

        setTimeout(() => map.invalidateSize(true), 100);
    }

    function centerLaPaz() {
        if (!map) return;
        map.setView(defaultCenter, defaultZoom, { animate: true });
        setTimeout(() => map.invalidateSize(true), 100);
    }

    function scheduleRefresh(seconds) {
        clearTimeout(refreshTimer);
        refreshTimer = setTimeout(() => loadMapData(false), Math.max(15, Number(seconds || 20)) * 1000);
    }

    function validPoint(lat, lng) {
        const latNumber = Number(lat);
        const lngNumber = Number(lng);

        return Number.isFinite(latNumber)
            && Number.isFinite(lngNumber)
            && latNumber !== 0
            && lngNumber !== 0
            && latNumber >= -90
            && latNumber <= 90
            && lngNumber >= -180
            && lngNumber <= 180;
    }

    function formatCoord(value) {
        const number = Number(value);
        return Number.isFinite(number) ? number.toFixed(6) : '-';
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>'"]/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            "'": '&#039;',
            '"': '&quot;'
        }[char]));
    }

    function escapeAttr(value) {
        return escapeHtml(value).replace(/`/g, '&#096;');
    }

    if (initMap()) {
        refreshButton.addEventListener('click', () => loadMapData(true));
        fitButton.addEventListener('click', fitMap);
        centerButton.addEventListener('click', centerLaPaz);

        filters.querySelectorAll('select').forEach(select => {
            select.addEventListener('change', () => loadMapData(true));
        });

        centerLaPaz();
        loadMapData(false);
    }
})();
</script>
@endpush
