@extends('layouts.app')

@section('title', 'Monitoreo de salud')
@section('module', 'Operaciones')

@section('content')
@php
    $groups = collect($groups ?? []);
    $pollSeconds = $pollSeconds ?? 5;
@endphp

<style>
    .health-page-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 18px;
    }

    .health-filter-card {
        margin-bottom: 18px;
    }

    .group-selector {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
        gap: 10px;
        margin-top: 12px;
    }

    .group-check {
        display: flex;
        gap: 10px;
        align-items: flex-start;
        padding: 12px;
        border-radius: 16px;
        border: 1px solid rgba(148, 163, 184, .20);
        background: rgba(15, 23, 42, .36);
        cursor: pointer;
    }

    .group-check input {
        margin-top: 3px;
    }

    .group-check strong {
        color: #e5e7eb;
        display: block;
    }

    .group-check small {
        color: #94a3b8;
        display: block;
        line-height: 1.35;
        margin-top: 2px;
    }

    .health-statusbar {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        color: #94a3b8;
        font-size: 13px;
        margin-top: 12px;
    }

    .mission-panel {
        margin-top: 18px;
    }

    .mission-head {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        align-items: center;
        flex-wrap: wrap;
        margin-bottom: 12px;
    }

    .mission-title {
        font-size: 18px;
        font-weight: 900;
        color: #f8fafc;
        margin: 0;
    }

    .mission-sub {
        color: #94a3b8;
        font-size: 13px;
        margin-top: 3px;
    }

    .members-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(330px, 1fr));
        gap: 14px;
    }

    .member-card {
        border: 1px solid rgba(148, 163, 184, .18);
        border-radius: 22px;
        background: rgba(15, 23, 42, .42);
        padding: 14px;
        box-shadow: 0 18px 40px rgba(0,0,0,.16);
    }

    .member-top {
        display: flex;
        gap: 12px;
        align-items: center;
        margin-bottom: 12px;
    }

    .member-photo {
        width: 54px;
        height: 54px;
        border-radius: 999px;
        object-fit: cover;
        border: 2px solid rgba(248, 113, 113, .55);
        background: rgba(30, 41, 59, .9);
    }

    .member-name {
        color: #f8fafc;
        font-weight: 900;
        font-size: 15px;
    }

    .member-meta {
        color: #94a3b8;
        font-size: 12px;
        margin-top: 2px;
    }

    .health-metrics {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .metric-box {
        border-radius: 16px;
        padding: 10px;
        background: rgba(2, 6, 23, .28);
        border: 1px solid rgba(148, 163, 184, .14);
    }

    .metric-label {
        color: #94a3b8;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: .04em;
        font-weight: 900;
    }

    .metric-value {
        color: #f8fafc;
        font-size: 22px;
        font-weight: 950;
        margin-top: 4px;
    }

    .metric-sub {
        color: #94a3b8;
        font-size: 11px;
        margin-top: 2px;
    }

    .status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border-radius: 999px;
        padding: 5px 9px;
        font-size: 11px;
        font-weight: 900;
        border: 1px solid rgba(148, 163, 184, .24);
    }

    .status-normal {
        background: rgba(22, 163, 74, .14);
        color: #bbf7d0;
        border-color: rgba(22, 163, 74, .28);
    }

    .status-alerta {
        background: rgba(245, 158, 11, .16);
        color: #fde68a;
        border-color: rgba(245, 158, 11, .30);
    }

    .status-critico {
        background: rgba(220, 38, 38, .18);
        color: #fecaca;
        border-color: rgba(220, 38, 38, .35);
    }

    .status-sin_datos {
        background: rgba(100, 116, 139, .16);
        color: #cbd5e1;
    }

    .wide {
        grid-column: 1 / -1;
    }

    .prediction-box {
        margin-top: 10px;
        border-radius: 16px;
        padding: 10px;
        background: rgba(88, 28, 135, .16);
        border: 1px solid rgba(168, 85, 247, .20);
    }

    .empty-health {
        border: 1px dashed rgba(148, 163, 184, .28);
        border-radius: 18px;
        padding: 22px;
        text-align: center;
        color: #94a3b8;
        background: rgba(15, 23, 42, .28);
    }
</style>

<div class="health-page-head">
    <div>
        <h1 class="page-title">Monitoreo de salud</h1>
        <p class="page-subtitle">
            Seguimiento en tiempo real por grupo operativo: BPM, SPO2, gases, ubicación y última predicción IA del día.
        </p>
    </div>

    <div class="inline-actions">
        <button type="button" class="btn btn-primary" id="healthRefreshBtn">Actualizar ahora</button>
    </div>
</div>

<div class="card health-filter-card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Seleccione grupos a monitorear</h2>
            <p class="card-subtitle">
                Cada grupo muestra su misión activa y todos sus integrantes registrados.
            </p>
        </div>
    </div>

    <div class="card-body">
        @if($groups->isEmpty())
            <div class="empty-health">No hay grupos activos registrados.</div>
        @else
            <div class="group-selector">
                @foreach($groups as $group)
                    <label class="group-check">
                        <input type="checkbox" class="js-health-group" value="{{ $group->id_grupo }}">
                        <span>
                            <strong>{{ $group->nom_grup }}</strong>
                            <small>
                                @if($group->id_mis)
                                    Misión: {{ $group->cod_mis }} · {{ $group->nom_mis }}
                                @else
                                    Sin misión activa asignada
                                @endif
                            </small>
                        </span>
                    </label>
                @endforeach
            </div>

            <div class="health-statusbar">
                <span id="healthStatusText">Seleccione uno o más grupos.</span>
                <span>Actualización automática cada {{ $pollSeconds }}s · Última actualización: <strong id="healthLastUpdate">-</strong></span>
            </div>
        @endif
    </div>
</div>

<div id="healthMonitorRoot">
    <div class="empty-health">Seleccione un grupo para iniciar el monitoreo.</div>
</div>

<script>
(function () {
    const root = document.getElementById('healthMonitorRoot');
    const checkboxes = Array.from(document.querySelectorAll('.js-health-group'));
    const statusText = document.getElementById('healthStatusText');
    const lastUpdate = document.getElementById('healthLastUpdate');
    const refreshBtn = document.getElementById('healthRefreshBtn');
    const pollMs = {{ (int) $pollSeconds }} * 1000;

    let timer = null;
    let loading = false;

    function selectedGroups() {
        return checkboxes
            .filter(input => input.checked)
            .map(input => input.value);
    }

    function badge(status) {
        const safe = status || 'sin_datos';
        const label = {
            normal: 'Normal',
            alerta: 'Alerta',
            critico: 'Crítico',
            sin_datos: 'Sin datos'
        }[safe] || safe;

        return `<span class="status-pill status-${safe}">${label}</span>`;
    }

    function valueOrDash(value, suffix = '') {
        if (value === null || value === undefined || value === '') {
            return '-';
        }

        return `${value}${suffix}`;
    }

    function shortTime(value) {
        if (!value) {
            return 'Sin señal hoy';
        }

        const date = new Date(String(value).replace(' ', 'T'));

        if (Number.isNaN(date.getTime())) {
            return value;
        }

        return date.toLocaleTimeString([], {hour: '2-digit', minute: '2-digit', second: '2-digit'});
    }

    function renderMember(member) {
        const bpm = member.bpm || null;
        const gas = member.gas || null;
        const gps = member.gps || null;
        const prediction = member.prediction || null;

        return `
            <article class="member-card">
                <div class="member-top">
                    <img class="member-photo" src="${member.photo_url}" alt="${member.name}" onerror="this.style.visibility='hidden'">
                    <div>
                        <div class="member-name">${member.name || 'Usuario'}</div>
                        <div class="member-meta">${member.rango || member.cargo || 'Sin cargo'} · ID ${member.id_user}</div>
                        <div class="member-meta">${member.tipo_sangre ? 'Sangre: ' + member.tipo_sangre : ''} ${member.especialidad ? ' · ' + member.especialidad : ''}</div>
                    </div>
                </div>

                <div class="health-metrics">
                    <div class="metric-box">
                        <div class="metric-label">BPM</div>
                        <div class="metric-value">${bpm ? valueOrDash(bpm.value) : '-'}</div>
                        <div class="metric-sub">${bpm ? shortTime(bpm.timestamp) : 'Sin señal hoy'}</div>
                    </div>

                    <div class="metric-box">
                        <div class="metric-label">SPO2</div>
                        <div class="metric-value">${bpm ? valueOrDash(bpm.spo2, '%') : '-'}</div>
                        <div class="metric-sub">${bpm ? badge(bpm.status) : badge('sin_datos')}</div>
                    </div>

                    <div class="metric-box">
                        <div class="metric-label">MQ4</div>
                        <div class="metric-value">${gas ? valueOrDash(gas.mq4_ppm) : '-'}</div>
                        <div class="metric-sub">Gas inflamable</div>
                    </div>

                    <div class="metric-box">
                        <div class="metric-label">MQ7 / MQ8</div>
                        <div class="metric-value">${gas ? valueOrDash(gas.mq7_ppm) : '-'}</div>
                        <div class="metric-sub">
                            H2: ${gas ? valueOrDash(gas.mq8_ppm) : '-'} · ${gas ? badge(gas.status) : badge('sin_datos')}
                        </div>
                    </div>

                    <div class="metric-box wide">
                        <div class="metric-label">GPS</div>
                        <div class="metric-value" style="font-size:15px;">
                            ${gps && gps.latitude && gps.longitude ? `${gps.latitude}, ${gps.longitude}` : 'Sin ubicación hoy'}
                        </div>
                        <div class="metric-sub">
                            Vel.: ${gps ? valueOrDash(gps.speed) : '-'} · Alt.: ${gps ? valueOrDash(gps.altitude) : '-'} · Sat.: ${gps ? valueOrDash(gps.satelites) : '-'}
                        </div>
                    </div>
                </div>

                <div class="prediction-box">
                    <div class="metric-label">Última predicción IA del día</div>
                    ${prediction ? `
                        <div class="metric-value" style="font-size:17px;">${prediction.predicted_name}</div>
                        <div class="metric-sub">
                            Prob.: ${prediction.probability !== null ? Math.round(prediction.probability * 100) + '%' : '-'} ·
                            Horizonte: ${prediction.horizon_sec || 0}s ·
                            ${badge(prediction.status)}
                        </div>
                        <div class="metric-sub">Registrada: ${shortTime(prediction.created_at)}</div>
                    ` : `
                        <div class="metric-value" style="font-size:17px;">Sin predicción</div>
                        <div class="metric-sub">No hay predicción IA registrada hoy para este usuario.</div>
                    `}
                </div>
            </article>
        `;
    }

    function renderPayload(payload) {
        if (!payload.ok) {
            root.innerHTML = `<div class="empty-health">${payload.message || 'No se pudo cargar el monitoreo.'}</div>`;
            return;
        }

        if (!payload.groups.length) {
            root.innerHTML = `<div class="empty-health">No hay datos para los grupos seleccionados.</div>`;
            return;
        }

        root.innerHTML = payload.groups.map(group => {
            const mission = group.mission || {};
            const missionText = mission.id_mis
                ? `${mission.cod_mis || ''} · ${mission.nom_mis || 'Misión'} · ${mission.nivel_mis || ''}`
                : 'Sin misión activa asignada';

            const members = group.members || [];

            return `
                <section class="card mission-panel">
                    <div class="card-body">
                        <div class="mission-head">
                            <div>
                                <h2 class="mission-title">${group.nom_grup}</h2>
                                <div class="mission-sub">${missionText}</div>
                            </div>
                            <div>${members.length} integrante(s)</div>
                        </div>

                        ${members.length
                            ? `<div class="members-grid">${members.map(renderMember).join('')}</div>`
                            : `<div class="empty-health">Este grupo no tiene integrantes activos.</div>`
                        }
                    </div>
                </section>
            `;
        }).join('');

        lastUpdate.textContent = new Date().toLocaleTimeString();
    }

    async function loadHealth() {
        const ids = selectedGroups();

        if (!ids.length) {
            root.innerHTML = `<div class="empty-health">Seleccione un grupo para iniciar el monitoreo.</div>`;
            statusText.textContent = 'Seleccione uno o más grupos.';
            lastUpdate.textContent = '-';
            return;
        }

        if (loading) {
            return;
        }

        loading = true;
        statusText.textContent = 'Actualizando monitoreo...';

        try {
            const url = `{{ url('/monitoreo-salud/grupo') }}/${ids.join(',')}`;
            const response = await fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const payload = await response.json();

            if (!response.ok) {
                throw new Error(payload.message || 'No se pudo cargar el monitoreo.');
            }

            renderPayload(payload);
            statusText.textContent = `Monitoreando ${ids.length} grupo(s).`;
        } catch (error) {
            root.innerHTML = `<div class="empty-health">${error.message}</div>`;
            statusText.textContent = 'Error al actualizar.';
        } finally {
            loading = false;
        }
    }

    function resetTimer() {
        if (timer) {
            clearInterval(timer);
        }

        timer = setInterval(loadHealth, pollMs);
    }

    checkboxes.forEach(input => {
        input.addEventListener('change', function () {
            loadHealth();
            resetTimer();
        });
    });

    refreshBtn?.addEventListener('click', loadHealth);

    resetTimer();
})();
</script>
@endsection
