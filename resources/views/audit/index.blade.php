@extends('layouts.app')

@section('title', 'Bitácora del sistema')
@section('module', 'Control')

@section('content')
@php
    $logsPaginator = $logs instanceof \Illuminate\Contracts\Pagination\Paginator ? $logs : null;
    $logsList = $logsPaginator ? collect($logs->items()) : collect($logs ?? []);
    $columns = collect($columns ?? []);
@endphp

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Bitácora del sistema</h2>
            <p class="card-subtitle">Consulta y exportación completa de acciones registradas.</p>
        </div>

        <div class="inline-actions">
            <a class="btn btn-blue" href="{{ request()->fullUrlWithQuery(['format' => 'pdf', 'page' => null]) }}">
                Exportar PDF completo
            </a>

            <a class="btn" href="{{ request()->fullUrlWithQuery(['export' => 1, 'page' => null]) }}">
                Exportar CSV completo
            </a>
        </div>
    </div>

    <div class="card-body">
        <form method="GET" class="form-grid">
            <div class="field">
                <label>Buscar</label>
                <input name="q" value="{{ request('q') }}" placeholder="Acción, tabla, detalle o IP">
            </div>

            <div class="field">
                <label>Acción</label>
                <select name="accion">
                    <option value="">Todas</option>
                    @foreach($actions ?? [] as $action)
                        <option value="{{ $action }}" @selected(request('accion') == $action)>{{ $action }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>Tabla</label>
                <select name="tabla">
                    <option value="">Todas</option>
                    @foreach($tables ?? [] as $table)
                        <option value="{{ $table }}" @selected(request('tabla') == $table)>{{ $table }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>Desde</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}">
            </div>

            <div class="field">
                <label>Hasta</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}">
            </div>

            <div class="field">
                <label>Por página</label>
                <select name="per_page">
                    <option value="25" @selected((int) request('per_page') === 25)>25</option>
                    <option value="50" @selected((int) request('per_page', 50) === 50)>50</option>
                    <option value="100" @selected((int) request('per_page') === 100)>100</option>
                    <option value="200" @selected((int) request('per_page') === 200)>200</option>
                </select>
            </div>

            <div class="inline-actions" style="align-items:end;">
                <button class="btn btn-primary" type="submit">Filtrar</button>
                <a class="btn" href="{{ route('audit.index') }}">Limpiar</a>
            </div>
        </form>
    </div>
</div>

<div class="card" style="margin-top:18px;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Registros</h2>
            <p class="card-subtitle">La tabla muestra la página actual; PDF/CSV exportan todos los datos filtrados.</p>
        </div>
    </div>

    <div class="card-body">
        @if($logsList->isEmpty())
            <div class="empty">No hay registros en la bitácora.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            @foreach($columns as $column)
                                <th>{{ \Illuminate\Support\Str::headline((string) $column) }}</th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($logsList as $log)
                            @php $row = json_decode(json_encode($log), true) ?: []; @endphp

                            <tr>
                                @foreach($columns as $column)
                                    @php
                                        $value = $row[$column] ?? null;

                                        if (is_array($value) || is_object($value)) {
                                            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                                        }
                                    @endphp

                                    <td>{{ \Illuminate\Support\Str::limit((string)($value ?? '-'), 120) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($logsPaginator)
                <div style="margin-top:16px;">
                    {{ $logsPaginator->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
