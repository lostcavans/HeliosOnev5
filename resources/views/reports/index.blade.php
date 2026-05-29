@extends('layouts.app')

@section('title', 'Reportes')
@section('module', 'Control y análisis')

@section('content')
@php
    $reportType = $reportType ?? request('report_type', '');
    $rows = collect($rows ?? []);
    $columns = collect($columns ?? []);
    $chartData = $chartData ?? [];
    $summary = $summary ?? [];
    $period = $period ?? [];
    $users = collect($users ?? []);
    $reportTypes = $reportTypes ?? [];
    $periodTypes = $periodTypes ?? [];
@endphp

<style>
    .reports-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }

    .report-type-card {
        border: 1px solid rgba(148, 163, 184, .20);
        border-radius: 20px;
        padding: 16px;
        background: rgba(15, 23, 42, .36);
        text-decoration: none;
        color: inherit;
        transition: .16s ease;
    }

    .report-type-card:hover,
    .report-type-card.active {
        border-color: rgba(248, 113, 113, .45);
        background: rgba(127, 29, 29, .22);
        transform: translateY(-1px);
    }

    .report-type-card strong {
        color: #f8fafc;
        display: block;
        font-size: 15px;
    }

    .report-type-card span {
        color: #94a3b8;
        display: block;
        font-size: 12px;
        margin-top: 5px;
        line-height: 1.35;
    }

    .report-filter-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(120px, 1fr));
        gap: 12px;
        align-items: end;
    }

    .report-summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 10px;
        margin-bottom: 16px;
    }

    .report-summary-item {
        border-radius: 16px;
        padding: 12px;
        background: rgba(2, 6, 23, .28);
        border: 1px solid rgba(148, 163, 184, .16);
    }

    .report-summary-item small {
        display: block;
        color: #94a3b8;
        text-transform: uppercase;
        font-weight: 900;
        font-size: 11px;
        letter-spacing: .04em;
    }

    .report-summary-item strong {
        display: block;
        margin-top: 4px;
        color: #f8fafc;
        font-size: 18px;
    }

    .chart-card {
        margin-bottom: 18px;
    }

    #healthChart {
        width: 100%;
        height: 320px;
        background: rgba(2, 6, 23, .24);
        border-radius: 18px;
        border: 1px solid rgba(148, 163, 184, .16);
    }

    @media(max-width: 1100px) {
        .report-filter-grid {
            grid-template-columns: repeat(2, minmax(160px, 1fr));
        }
    }

    @media(max-width: 720px) {
        .report-filter-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Módulo de reportes</h2>
            <p class="card-subtitle">
                Reportes operativos con membrete institucional y exportación completa de datos filtrados.
            </p>
        </div>
    </div>

    <div class="card-body">
        <div class="reports-grid">
            <a class="report-type-card {{ $reportType === 'health_bpm_spo2' ? 'active' : '' }}" href="{{ route('reports.index', ['report_type' => 'health_bpm_spo2', 'period_type' => 'day', 'date' => now()->toDateString()]) }}">
                <strong>BPM / SpO2 por usuario</strong>
                <span>Gráfica y datos por día, semana o mes.</span>
            </a>

            <a class="report-type-card {{ $reportType === 'missions' ? 'active' : '' }}" href="{{ route('reports.index', ['report_type' => 'missions', 'period_type' => 'month', 'year' => now()->year, 'month' => now()->month]) }}">
                <strong>Misiones</strong>
                <span>Consulta por año, semestre o mes.</span>
            </a>

            <a class="report-type-card {{ $reportType === 'users' ? 'active' : '' }}" href="{{ route('reports.index', ['report_type' => 'users']) }}">
                <strong>Usuarios</strong>
                <span>Funcionarios, cargos, grupos, turnos y estado.</span>
            </a>

            <a class="report-type-card {{ $reportType === 'inventory_status' ? 'active' : '' }}" href="{{ route('reports.index', ['report_type' => 'inventory_status']) }}">
                <strong>Estado de inventario</strong>
                <span>Estado actual de equipos y productos.</span>
            </a>

            <a class="report-type-card {{ $reportType === 'inventory_movements' ? 'active' : '' }}" href="{{ route('reports.index', ['report_type' => 'inventory_movements', 'period_type' => 'month']) }}">
                <strong>Movimiento de inventario</strong>
                <span>Año, semestre, mes, semana o día. Filtro por usuario.</span>
            </a>
        </div>
    </div>
</div>

@if($reportType)
    <div class="card" style="margin-top:18px;">
        <div class="card-header">
            <div>
                <h2 class="card-title">{{ $title ?? 'Reporte' }}</h2>
                <p class="card-subtitle">
                    Configure filtros y exporte todos los datos resultantes.
                </p>
            </div>

            <div class="inline-actions">
                <button
                    type="button"
                    class="btn btn-blue js-report-export"
                    data-export-url="{{ request()->fullUrlWithQuery(['format' => 'pdf']) }}"
                >
                    Exportar PDF
                </button>

                <button
                    type="button"
                    class="btn js-report-export"
                    data-export-url="{{ request()->fullUrlWithQuery(['format' => 'csv', 'export' => 1]) }}"
                >
                    Exportar CSV
                </button>
            </div>
        </div>

        <div class="card-body">
            <form method="GET" action="{{ route('reports.index') }}">
                <input type="hidden" name="report_type" value="{{ $reportType }}">

                <div class="report-filter-grid">
                    @if(in_array($reportType, ['health_bpm_spo2', 'inventory_movements'], true))
                        <div class="field">
                            <label>Usuario</label>
                            <select name="user_id" @if($reportType === 'health_bpm_spo2') required @endif>
                                <option value="">Todos</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id_user }}" @selected((string)request('user_id') === (string)$user->id_user)>
                                        {{ $user->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if($reportType !== 'users' && $reportType !== 'inventory_status')
                        <div class="field">
                            <label>Tipo de período</label>
                            <select name="period_type">
                                @foreach($periodTypes as $key => $label)
                                    @if($reportType === 'missions' && !in_array($key, ['month', 'semester', 'year'], true))
                                        @continue
                                    @endif

                                    @if($reportType === 'health_bpm_spo2' && !in_array($key, ['day', 'week', 'month'], true))
                                        @continue
                                    @endif

                                    <option value="{{ $key }}" @selected(request('period_type', $period['type'] ?? 'month') === $key)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label>Fecha base</label>
                            <input type="date" name="date" value="{{ request('date', $period['date'] ?? now()->toDateString()) }}">
                        </div>

                        <div class="field">
                            <label>Año</label>
                            <input type="number" name="year" value="{{ request('year', $period['year'] ?? now()->year) }}" min="2020" max="2100">
                        </div>

                        <div class="field">
                            <label>Mes</label>
                            <select name="month">
                                @for($m = 1; $m <= 12; $m++)
                                    <option value="{{ $m }}" @selected((int)request('month', $period['month'] ?? now()->month) === $m)>
                                        {{ str_pad($m, 2, '0', STR_PAD_LEFT) }}
                                    </option>
                                @endfor
                            </select>
                        </div>

                        <div class="field">
                            <label>Semestre</label>
                            <select name="semester">
                                <option value="1" @selected((int)request('semester', $period['semester'] ?? 1) === 1)>1º semestre</option>
                                <option value="2" @selected((int)request('semester', $period['semester'] ?? 1) === 2)>2º semestre</option>
                            </select>
                        </div>
                    @endif

                    <div class="inline-actions">
                        <button type="submit" class="btn btn-primary">Filtrar</button>
                        <a href="{{ route('reports.index', ['report_type' => $reportType]) }}" class="btn">Limpiar</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if(!empty($summary))
        <div class="card" style="margin-top:18px;">
            <div class="card-body">
                <div class="report-summary-grid">
                    @foreach($summary as $key => $value)
                        <div class="report-summary-item">
                            <small>{{ \Illuminate\Support\Str::headline((string)$key) }}</small>
                            <strong>{{ $value === null ? '-' : $value }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    @if($reportType === 'health_bpm_spo2')
        <div class="card chart-card" style="margin-top:18px;">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Gráfica BPM / SpO2</h2>
                    <p class="card-subtitle">La gráfica muestra hasta 500 puntos para mantener buen rendimiento en pantalla.</p>
                </div>
            </div>

            <div class="card-body">
                <canvas id="healthChart"></canvas>
            </div>
        </div>
    @endif

    <div class="card" style="margin-top:18px;">
        <div class="card-header">
            <div>
                <h2 class="card-title">Datos del reporte</h2>
                <p class="card-subtitle">
                    En pantalla se visualiza el resultado filtrado. PDF/CSV exportan todos los datos filtrados.
                </p>
            </div>
        </div>

        <div class="card-body">
            @if($rows->isEmpty())
                <div class="empty">No hay datos para los filtros seleccionados.</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                @foreach($columns as $label)
                                    <th>{{ $label }}</th>
                                @endforeach
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($rows->take(500) as $row)
                                @php $array = (array)$row; @endphp
                                <tr>
                                    @foreach($columns->keys() as $key)
                                        <td>{{ $array[$key] ?? '-' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($rows->count() > 500)
                    <div class="module-note" style="margin-top:14px;">
                        Se muestran 500 registros en pantalla para rendimiento. La exportación PDF/CSV incluye los {{ $rows->count() }} registros filtrados.
                    </div>
                @endif
            @endif
        </div>
    </div>
@endif

@if($reportType === 'health_bpm_spo2')
<script>
(function () {
    const data = @json($chartData);
    const canvas = document.getElementById('healthChart');

    if (!canvas || !data.length) {
        return;
    }

    const ctx = canvas.getContext('2d');
    const ratio = window.devicePixelRatio || 1;
    const rect = canvas.getBoundingClientRect();

    canvas.width = rect.width * ratio;
    canvas.height = 320 * ratio;
    ctx.scale(ratio, ratio);

    const width = rect.width;
    const height = 320;
    const padding = 42;

    const bpmValues = data.map(item => item.bpm).filter(value => value !== null);
    const spo2Values = data.map(item => item.spo2).filter(value => value !== null);
    const allValues = bpmValues.concat(spo2Values);

    if (!allValues.length) {
        return;
    }

    const min = Math.min(...allValues, 40);
    const max = Math.max(...allValues, 160);
    const span = Math.max(1, max - min);

    function x(index) {
        if (data.length <= 1) {
            return padding;
        }

        return padding + ((width - padding * 2) * index / (data.length - 1));
    }

    function y(value) {
        return height - padding - ((value - min) / span) * (height - padding * 2);
    }

    function drawGrid() {
        ctx.strokeStyle = 'rgba(148, 163, 184, .28)';
        ctx.lineWidth = 1;

        for (let i = 0; i <= 5; i++) {
            const yy = padding + ((height - padding * 2) * i / 5);
            ctx.beginPath();
            ctx.moveTo(padding, yy);
            ctx.lineTo(width - padding, yy);
            ctx.stroke();
        }

        ctx.fillStyle = '#94a3b8';
        ctx.font = '11px Arial';
        ctx.fillText('BPM', padding, 18);
        ctx.fillText('SpO2', padding + 56, 18);
    }

    function drawLine(key, color) {
        ctx.strokeStyle = color;
        ctx.lineWidth = 2;
        ctx.beginPath();

        let started = false;

        data.forEach((item, index) => {
            const value = item[key];

            if (value === null || value === undefined) {
                return;
            }

            if (!started) {
                ctx.moveTo(x(index), y(value));
                started = true;
            } else {
                ctx.lineTo(x(index), y(value));
            }
        });

        ctx.stroke();
    }

    drawGrid();

    ctx.fillStyle = '#f87171';
    ctx.fillRect(padding + 30, 10, 18, 6);
    ctx.fillStyle = '#60a5fa';
    ctx.fillRect(padding + 88, 10, 18, 6);

    drawLine('bpm', '#f87171');
    drawLine('spo2', '#60a5fa');
})();
</script>
@endif

<iframe
    id="reportExportFrame"
    name="reportExportFrame"
    style="display:none;width:0;height:0;border:0;"
    title="Descarga de reportes"
></iframe>

<script>
(function () {
    const frame = document.getElementById('reportExportFrame');
    const buttons = document.querySelectorAll('.js-report-export');

    if (!frame || !buttons.length) {
        return;
    }

    buttons.forEach(function (button) {
        button.addEventListener('click', function () {
            const url = button.getAttribute('data-export-url');

            if (!url) {
                return;
            }

            const originalText = button.textContent;
            button.disabled = true;
            button.textContent = 'Preparando...';

            /*
             * La descarga se dispara dentro de un iframe oculto.
             * Así la pantalla principal no navega a /reportes?format=pdf
             * y no queda cargando indefinidamente después de descargar.
             */
            frame.src = url;

            setTimeout(function () {
                button.disabled = false;
                button.textContent = originalText;
            }, 1800);
        });
    });
})();
</script>

@endsection
