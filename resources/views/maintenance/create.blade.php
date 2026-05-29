@extends('layouts.app')

@section('title', 'Nuevo mantenimiento')
@section('module', 'Recursos')

@section('content')
@php
    $items = collect($items ?? []);
    $repuestos = collect($repuestos ?? []);
    $selectedEquipo = request('id_equipo');
    $selectedFecha = request('fecha') ?: now()->toDateString();
@endphp

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Nuevo mantenimiento</h2>
            <p class="card-subtitle">Programa mantenimiento para equipos especializados y registra repuestos utilizados desde la tabla de repuestos.</p>
        </div>

        <a class="btn" href="{{ route('maintenance.index') }}">Volver al calendario</a>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('maintenance.store') }}">
            @csrf

            <div class="form-grid">
                <div class="field">
                    <label>Equipo especializado</label>
                    <select name="id_equipo" required>
                        <option value="">Seleccione un equipo</option>
                        @foreach($items as $item)
                            <option value="{{ $item->id_item }}" @selected((string) old('id_equipo', $selectedEquipo) === (string) $item->id_item)>
                                {{ $item->nombre }} — {{ $item->estado_equipo ?: 'sin estado' }} — {{ $item->ubicacion ?: 'sin ubicación' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label>Tipo de mantenimiento</label>
                    <select name="tipo_mantenimiento" required>
                        <option value="preventivo" @selected(old('tipo_mantenimiento') === 'preventivo')>Preventivo</option>
                        <option value="correctivo" @selected(old('tipo_mantenimiento') === 'correctivo')>Correctivo</option>
                        <option value="predictivo" @selected(old('tipo_mantenimiento') === 'predictivo')>Predictivo</option>
                    </select>
                </div>

                <div class="field">
                    <label>Fecha programada</label>
                    <input type="date" name="fecha_programada" value="{{ old('fecha_programada', $selectedFecha) }}" required>
                </div>

                <div class="field">
                    <label>Costo estimado</label>
                    <input type="number" step="0.01" min="0" name="costo" value="{{ old('costo') }}" placeholder="0.00">
                </div>

                <div class="field" style="grid-column:1/-1;">
                    <label>Descripción</label>
                    <textarea name="descripcion" rows="3" required placeholder="Detalle del mantenimiento a realizar.">{{ old('descripcion') }}</textarea>
                </div>

                <div class="field" style="grid-column:1/-1;">
                    <label>Observaciones</label>
                    <textarea name="observaciones" rows="3" placeholder="Observaciones adicionales.">{{ old('observaciones') }}</textarea>
                </div>
            </div>

            <div class="card" style="margin-top:18px;">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Repuestos utilizados</h2>
                        <p class="card-subtitle">Lista cargada desde la tabla <strong>repuestos</strong> de la base de datos.</p>
                    </div>
                </div>

                <div class="card-body">
                    @if($repuestos->isEmpty())
                        <div class="empty">No hay repuestos registrados en la base de datos.</div>
                    @else
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th style="width:70px;">Usar</th>
                                        <th>Repuesto</th>
                                        <th>Modelo compatible</th>
                                        <th>Stock</th>
                                        <th>Ubicación</th>
                                        <th style="width:130px;">Cantidad usada</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach($repuestos as $index => $repuesto)
                                        @php
                                            $oldId = old("repuestos.$index.id_repuesto");
                                            $oldQty = old("repuestos.$index.cantidad");
                                            $checked = (string) $oldId === (string) $repuesto->id_repuesto;
                                        @endphp

                                        <tr>
                                            <td>
                                                <input
                                                    type="checkbox"
                                                    class="js-repuesto-check"
                                                    data-target="qty-{{ $repuesto->id_repuesto }}"
                                                    name="repuestos[{{ $index }}][id_repuesto]"
                                                    value="{{ $repuesto->id_repuesto }}"
                                                    @checked($checked)
                                                >
                                            </td>

                                            <td>
                                                <strong>{{ $repuesto->nombre }}</strong>
                                                <br>
                                                <span style="color:#94a3b8;">{{ $repuesto->descripcion ?: 'Sin descripción' }}</span>
                                            </td>

                                            <td>{{ $repuesto->modelo_compatible ?: '-' }}</td>

                                            <td>
                                                <span class="badge {{ (int) $repuesto->cantidad > 0 ? 'badge-green' : 'badge-red' }}">
                                                    {{ (int) $repuesto->cantidad }}
                                                </span>
                                            </td>

                                            <td>{{ $repuesto->ubicacion ?: '-' }}</td>

                                            <td>
                                                <input
                                                    id="qty-{{ $repuesto->id_repuesto }}"
                                                    type="number"
                                                    min="1"
                                                    max="{{ max(1, (int) $repuesto->cantidad) }}"
                                                    name="repuestos[{{ $index }}][cantidad]"
                                                    value="{{ $oldQty ?: 1 }}"
                                                    {{ $checked ? '' : 'disabled' }}
                                                >
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <p style="color:#94a3b8;font-size:13px;margin-top:10px;">
                            Esta selección se guarda dentro del mantenimiento. No se descuenta stock automáticamente para evitar bajas antes de la ejecución real del servicio.
                        </p>
                    @endif
                </div>
            </div>

            <div class="inline-actions" style="margin-top:18px;">
                <button class="btn btn-primary" type="submit">Programar mantenimiento</button>
                <a class="btn" href="{{ route('maintenance.index') }}">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    document.querySelectorAll('.js-repuesto-check').forEach(function (checkbox) {
        const target = document.getElementById(checkbox.dataset.target);

        if (!target) {
            return;
        }

        checkbox.addEventListener('change', function () {
            target.disabled = !checkbox.checked;

            if (checkbox.checked && (!target.value || Number(target.value) <= 0)) {
                target.value = 1;
            }
        });
    });
})();
</script>
@endsection
