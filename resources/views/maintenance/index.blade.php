@extends('layouts.app')

@section('title', 'Mantenimiento')
@section('module', 'Recursos')

@section('content')
@php
    use Carbon\Carbon;

    $items = collect($items ?? []);
    $calendarEvents = collect($calendarEvents ?? []);
    $month = $calendarMonth instanceof Carbon ? $calendarMonth->copy() : now()->startOfMonth();
    $eventsByDate = $calendarEvents->groupBy('date');

    $maintPaginator = $maintenances instanceof \Illuminate\Contracts\Pagination\Paginator ? $maintenances : null;
    $maintList = $maintPaginator ? collect($maintenances->items()) : collect($maintenances ?? []);

    $startGrid = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
    $endGrid = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
    $cursor = $startGrid->copy();

    $statusBadge = function ($status) {
        return match ((string) $status) {
            'pendiente' => 'badge-yellow',
            'en_proceso' => 'badge-blue',
            'completado' => 'badge-green',
            'cancelado' => 'badge-red',
            'reprogramado' => 'badge-gray',
            default => 'badge-gray',
        };
    };

    $repuestosText = function ($value) {
        if (!$value) {
            return 'Sin repuestos registrados.';
        }

        $decoded = json_decode((string) $value, true);

        if (!is_array($decoded)) {
            return (string) $value;
        }

        return collect($decoded)
            ->map(function ($row) {
                $name = $row['nombre'] ?? 'Repuesto';
                $qty = $row['cantidad'] ?? 1;
                $model = $row['modelo_compatible'] ?? null;

                return $name . ' x ' . $qty . ($model ? ' (' . $model . ')' : '');
            })
            ->join('; ');
    };
@endphp

<style>
    .maintenance-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
        margin-bottom: 18px;
    }

    .calendar-card {
        overflow: hidden;
    }

    .calendar-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        padding-bottom: 14px;
        border-bottom: 1px solid rgba(148, 163, 184, .18);
    }

    .calendar-title {
        margin: 0;
        font-size: 22px;
        font-weight: 900;
        color: #e5e7eb;
        text-transform: capitalize;
    }

    .calendar-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 8px;
        margin-top: 14px;
    }

    .calendar-weekday {
        color: #94a3b8;
        font-weight: 900;
        font-size: 12px;
        text-align: center;
        text-transform: uppercase;
        letter-spacing: .04em;
    }

    .calendar-day {
        min-height: 112px;
        border: 1px solid rgba(148, 163, 184, .14);
        background: rgba(15, 23, 42, .38);
        border-radius: 16px;
        padding: 10px;
        overflow: hidden;
    }

    .calendar-day.is-other-month {
        opacity: .42;
    }

    .calendar-day.is-today {
        border-color: rgba(251, 191, 36, .8);
        box-shadow: inset 0 0 0 1px rgba(251, 191, 36, .25);
    }

    .day-number {
        display: flex;
        justify-content: space-between;
        align-items: center;
        color: #e5e7eb;
        font-weight: 900;
        font-size: 13px;
        margin-bottom: 7px;
    }

    .event-dot {
        width: 8px;
        height: 8px;
        border-radius: 999px;
        background: #f97316;
        box-shadow: 0 0 0 4px rgba(249, 115, 22, .14);
    }

    .calendar-event {
        display: block;
        text-decoration: none;
        margin-top: 6px;
        padding: 6px 7px;
        border-radius: 10px;
        background: rgba(248, 113, 113, .12);
        color: #fecaca;
        font-size: 11px;
        line-height: 1.25;
        border: 1px solid rgba(248, 113, 113, .20);
    }

    .calendar-event.equipment_due {
        background: rgba(251, 191, 36, .12);
        color: #fde68a;
        border-color: rgba(251, 191, 36, .20);
    }

    .calendar-more {
        margin-top: 6px;
        color: #94a3b8;
        font-size: 11px;
        font-weight: 800;
    }

    .maintenance-list-card {
        scroll-margin-top: 90px;
    }

    @media (max-width: 900px) {
        .calendar-grid {
            gap: 6px;
        }

        .calendar-day {
            min-height: 92px;
            padding: 8px;
        }

        .calendar-event {
            display: none;
        }

        .calendar-more {
            display: block;
        }
    }
</style>

<div class="maintenance-toolbar">
    <div>
        <h1 class="page-title" style="margin-bottom:4px;">Mantenimiento</h1>
        <p class="page-subtitle">Calendario operativo de equipos especializados y mantenimientos programados.</p>
    </div>

    <a class="btn btn-primary" href="{{ route('maintenance.create') }}">
        + Nuevo mantenimiento
    </a>
</div>

<div class="card calendar-card">
    <div class="card-body">
        <div class="calendar-head">
            <a class="btn" href="{{ route('maintenance.index', ['month' => $prevMonth]) }}">← Mes anterior</a>

            <h2 class="calendar-title">{{ $month->translatedFormat('F Y') }}</h2>

            <a class="btn" href="{{ route('maintenance.index', ['month' => $nextMonth]) }}">Mes siguiente →</a>
        </div>

        <div class="calendar-grid">
            @foreach(['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'] as $dayName)
                <div class="calendar-weekday">{{ $dayName }}</div>
            @endforeach

            @while($cursor <= $endGrid)
                @php
                    $dateKey = $cursor->toDateString();
                    $dayEvents = collect($eventsByDate->get($dateKey, []));
                    $visibleEvents = $dayEvents->take(3);
                @endphp

                <div class="calendar-day {{ $cursor->month !== $month->month ? 'is-other-month' : '' }} {{ $cursor->isToday() ? 'is-today' : '' }}">
                    <div class="day-number">
                        <span>{{ $cursor->day }}</span>
                        @if($dayEvents->isNotEmpty())
                            <span class="event-dot"></span>
                        @endif
                    </div>

                    @foreach($visibleEvents as $event)
                        <a class="calendar-event {{ $event['type'] ?? '' }}" href="{{ $event['url'] ?? '#' }}" title="{{ $event['title'] ?? '' }}">
                            {{ \Illuminate\Support\Str::limit($event['title'] ?? 'Evento', 42) }}
                        </a>
                    @endforeach

                    @if($dayEvents->count() > 3)
                        <div class="calendar-more">+{{ $dayEvents->count() - 3 }} más</div>
                    @endif
                </div>

                @php $cursor->addDay(); @endphp
            @endwhile
        </div>
    </div>
</div>

<div class="grid grid-3" style="margin-top:18px;">
    <div class="card metric-card">
        <div class="metric-icon">🛠️</div>
        <div class="metric-label">Pendientes</div>
        <div class="metric-value">{{ $maintList->where('estado', 'pendiente')->count() }}</div>
        <div class="metric-help">En la página actual.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">⚠️</div>
        <div class="metric-label">Equipos con atención</div>
        <div class="metric-value">{{ $items->count() }}</div>
        <div class="metric-help">Especializados con mantenimiento o alerta.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">✅</div>
        <div class="metric-label">Completados</div>
        <div class="metric-value">{{ $maintList->where('estado', 'completado')->count() }}</div>
        <div class="metric-help">En la página actual.</div>
    </div>
</div>

<div class="grid grid-2" style="margin-top:18px;">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Equipos que requieren atención</h2>
                <p class="card-subtitle">Equipos especializados no disponibles o con próximo mantenimiento.</p>
            </div>
        </div>

        <div class="card-body">
            @if($items->isEmpty())
                <div class="empty">No hay equipos pendientes.</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Equipo</th>
                                <th>Estado</th>
                                <th>Próximo mantenimiento</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($items as $item)
                                <tr>
                                    <td>
                                        <strong>{{ $item->nombre }}</strong>
                                        <br>
                                        <span style="color:#94a3b8;">{{ $item->ubicacion ?: 'Sin ubicación' }}</span>
                                    </td>
                                    <td>
                                        <span class="badge badge-yellow">{{ $item->estado_equipo ?: 'Sin estado' }}</span>
                                    </td>
                                    <td>{{ $item->proximo_mantenimiento ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card maintenance-list-card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Historial de mantenimientos</h2>
                <p class="card-subtitle">Mantenimientos programados y ejecutados.</p>
            </div>
        </div>

        <div class="card-body">
            @if($maintList->isEmpty())
                <div class="empty">No hay mantenimientos registrados.</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Equipo</th>
                                <th>Fecha</th>
                                <th>Tipo</th>
                                <th>Estado</th>
                                <th>Repuestos utilizados</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($maintList as $m)
                                <tr id="maintenance-{{ $m->id_mantenimiento }}">
                                    <td>
                                        <strong>{{ $m->equipo_nombre ?? ('Equipo #' . $m->id_equipo) }}</strong>
                                        <br>
                                        <span style="color:#94a3b8;">{{ $m->descripcion }}</span>
                                    </td>
                                    <td>{{ $m->fecha_programada }}</td>
                                    <td>{{ ucfirst((string) $m->tipo_mantenimiento) }}</td>
                                    <td>
                                        <span class="badge {{ $statusBadge($m->estado) }}">
                                            {{ str_replace('_', ' ', ucfirst((string) $m->estado)) }}
                                        </span>
                                    </td>
                                    <td>{{ $repuestosText($m->repuestos_utilizados) }}</td>
                                    <td>
                                        <div class="inline-actions">
                                            <a class="btn btn-blue" href="{{ route('maintenance.pdf', $m->id_mantenimiento) }}">PDF</a>

                                            @if($m->estado !== 'completado')
                                                <form method="POST" action="{{ route('maintenance.finish', $m->id_mantenimiento) }}" onsubmit="return confirm('¿Finalizar este mantenimiento?')">
                                                    @csrf
                                                    <button class="btn" type="submit">Finalizar</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($maintPaginator)
                    <div style="margin-top:16px;">
                        {{ $maintPaginator->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection
