@extends('layouts.app')

@section('title', 'Inventario')
@section('module', 'Operaciones')

@section('content')
@php
    $tab = $tab ?? request('tab', 'general');
    $generalList = collect($generalItems instanceof \Illuminate\Contracts\Pagination\Paginator ? $generalItems->items() : ($generalItems ?? []));
    $specializedList = collect($specializedItems instanceof \Illuminate\Contracts\Pagination\Paginator ? $specializedItems->items() : ($specializedItems ?? []));
    $movementsList = collect($movements instanceof \Illuminate\Contracts\Pagination\Paginator ? $movements->items() : ($movements ?? []));
    $categories = collect($categories ?? []);
    $generalStockItems = collect($generalStockItems ?? []);
@endphp


<style>
    .inventory-item-cell {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 240px;
    }

    .inventory-thumb {
        width: 56px;
        height: 56px;
        min-width: 56px;
        border-radius: 16px;
        object-fit: cover;
        border: 1px solid rgba(255,255,255,.12);
        background: rgba(15,23,42,.72);
        box-shadow: 0 10px 24px rgba(0,0,0,.20);
    }

    .inventory-thumb-placeholder {
        width: 56px;
        height: 56px;
        min-width: 56px;
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px dashed rgba(255,255,255,.18);
        background: rgba(15,23,42,.55);
        color: #94a3b8;
        font-size: 22px;
    }

    .inventory-item-name {
        display: block;
        font-weight: 900;
        color: #e5e7eb;
    }

    .inventory-item-desc {
        display: block;
        color: #94a3b8;
        font-size: 12px;
        line-height: 1.35;
        max-width: 320px;
    }
</style>

@if(session('success'))
    <div class="alert alert-success" style="margin-bottom:18px;">{{ session('success') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger" style="margin-bottom:18px;">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="grid grid-4">
    <div class="card metric-card">
        <div class="metric-icon">📦</div>
        <div class="metric-label">Items generales</div>
        <div class="metric-value">{{ $generalItems instanceof \Illuminate\Contracts\Pagination\Paginator ? $generalItems->total() : $generalList->count() }}</div>
        <div class="metric-help">Material común y repuestos.</div>
    </div>
    <div class="card metric-card">
        <div class="metric-icon">🎛️</div>
        <div class="metric-label">Especializados</div>
        <div class="metric-value">{{ $specializedItems instanceof \Illuminate\Contracts\Pagination\Paginator ? $specializedItems->total() : $specializedList->count() }}</div>
        <div class="metric-help">Control por unidad.</div>
    </div>
    <div class="card metric-card">
        <div class="metric-icon">🧾</div>
        <div class="metric-label">Movimientos</div>
        <div class="metric-value">{{ $movements instanceof \Illuminate\Contracts\Pagination\Paginator ? $movements->total() : $movementsList->count() }}</div>
        <div class="metric-help">Entradas registradas.</div>
    </div>
    <div class="card metric-card">
        <div class="metric-icon">🏷️</div>
        <div class="metric-label">Categorías especializadas</div>
        <div class="metric-value">{{ $categories->count() }}</div>
        <div class="metric-help">Solo para equipos especializados.</div>
    </div>
</div>

<div class="card" style="margin-top:18px;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Inventario</h2>
            <p class="card-subtitle">ABM separado entre items generales y equipos especializados.</p>
        </div>
        <div class="inline-actions">
            <a class="btn btn-primary" href="{{ route('inventory.create', ['type' => 'general']) }}">+ Nuevo item general</a>
            <a class="btn btn-blue" href="{{ route('inventory.create', ['type' => 'specialized']) }}">+ Nuevo equipo especializado</a>
        </div>
    </div>

    <div class="card-body">
        <div class="inline-actions" style="margin-bottom:16px;">
            <a class="btn {{ $tab === 'general' ? 'btn-primary' : '' }}" href="{{ route('inventory.index', ['tab' => 'general']) }}">Items generales</a>
            <a class="btn {{ $tab === 'specialized' ? 'btn-primary' : '' }}" href="{{ route('inventory.index', ['tab' => 'specialized']) }}">Equipos especializados</a>
            <a class="btn {{ $tab === 'movements' ? 'btn-primary' : '' }}" href="{{ route('inventory.index', ['tab' => 'movements']) }}">Movimientos</a>
        </div>

        @if($tab === 'general')
            <div class="grid grid-2" style="align-items:start;">
                <div>
                    <h3 style="margin-top:0;">Items generales registrados</h3>
                    @if($generalList->isEmpty())
                        <div class="empty">No hay items generales registrados.</div>
                    @else
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Tipo</th>
                                        <th>Cantidad</th>
                                        <th>Ubicación</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($generalList as $item)
                                        <tr>
                                            <td>
                                                <div class="inventory-item-cell">
                                                    @if(!empty($item->image_url))
                                                        <img class="inventory-thumb" src="{{ $item->image_url }}" alt="{{ $item->nombre }}">
                                                    @else
                                                        <span class="inventory-thumb-placeholder">📦</span>
                                                    @endif
                                                    <div>
                                                        <span class="inventory-item-name">{{ $item->nombre }}</span>
                                                        <span class="inventory-item-desc">{{ $item->descripcion ?: 'Sin descripción' }}</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>{{ (int)$item->id_tipo_inventario === 3 ? 'Repuesto' : 'General' }}</td>
                                            <td><strong>{{ $item->cantidad }}</strong> {{ $item->unidad_medida }}</td>
                                            <td>{{ $item->ubicacion ?: '-' }}</td>
                                            <td>
                                                <div class="inline-actions">
                                                    <a class="btn btn-blue" href="{{ route('inventory.edit', $item->id_item) }}">Editar</a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div style="margin-top:16px;">{{ $generalItems->links() }}</div>
                    @endif
                </div>

                <div class="card" style="background:rgba(255,255,255,.035);">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Ingresar más items</h3>
                            <p class="card-subtitle">Reposición de productos ya registrados.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ $generalStockItems->isNotEmpty() ? route('inventory.stock-in', $generalStockItems->first()->id_item) : '#' }}" id="stockInForm">
                            @csrf
                            <div class="field">
                                <label>Producto registrado</label>
                                <select id="stockItemSelect" required onchange="document.getElementById('stockInForm').action=this.options[this.selectedIndex].dataset.action;">
                                    @forelse($generalStockItems as $item)
                                        <option value="{{ $item->id_item }}" data-action="{{ route('inventory.stock-in', $item->id_item) }}">
                                            {{ $item->nombre }} — Stock actual: {{ $item->cantidad }} {{ $item->unidad_medida }}
                                        </option>
                                    @empty
                                        <option value="">No hay productos generales registrados</option>
                                    @endforelse
                                </select>
                            </div>
                            <div class="field"><label>Cantidad a ingresar</label><input type="number" name="cantidad" min="1" value="1" required></div>
                            <div class="field"><label>Motivo</label><input name="motivo" maxlength="255" value="Reposición de stock"></div>
                            <div class="field"><label>Destino / ubicación</label><input name="destino" maxlength="100"></div>
                            <div class="field"><label>Observaciones</label><textarea name="observaciones" rows="3"></textarea></div>
                            <button class="btn btn-primary" type="submit" @disabled($generalStockItems->isEmpty())>Ingresar stock</button>
                        </form>
                    </div>
                </div>
            </div>
        @elseif($tab === 'specialized')
            <h3 style="margin-top:0;">Equipos especializados</h3>
            <p style="color:#94a3b8;">Las categorías cargadas desde <strong>categorias_almacen</strong> aplican solamente a esta sección.</p>
            @if($specializedList->isEmpty())
                <div class="empty">No hay equipos especializados registrados.</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Equipo</th>
                                <th>Categoría</th>
                                <th>Estado</th>
                                <th>Mantenimiento</th>
                                <th>Ubicación</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($specializedList as $item)
                                <tr>
                                    <td>
                                        <div class="inventory-item-cell">
                                            @if(!empty($item->image_url))
                                                <img class="inventory-thumb" src="{{ $item->image_url }}" alt="{{ $item->nombre }}">
                                            @else
                                                <span class="inventory-thumb-placeholder">🎛️</span>
                                            @endif
                                            <div>
                                                <span class="inventory-item-name">{{ $item->nombre }}</span>
                                                <span class="inventory-item-desc">{{ $item->descripcion ?: 'Sin descripción' }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $item->categoria_nombre ?? $item->categoria ?? '-' }}</td>
                                    <td><span class="badge badge-yellow">{{ $item->estado_equipo ?: 'no_calibrado' }}</span></td>
                                    <td>{{ !empty($item->proximo_mantenimiento) ? $item->proximo_mantenimiento : '-' }}</td>
                                    <td>{{ $item->ubicacion ?: '-' }}</td>
                                    <td><a class="btn btn-blue" href="{{ route('inventory.edit', $item->id_item) }}">Editar</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div style="margin-top:16px;">{{ $specializedItems->links() }}</div>
            @endif
        @else
            <h3 style="margin-top:0;">Movimientos de inventario</h3>
            @if($movementsList->isEmpty())
                <div class="empty">No hay movimientos registrados.</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Item</th>
                                <th>Cantidad</th>
                                <th>Motivo</th>
                                <th>Responsable</th>
                                <th>PDF</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($movementsList as $mov)
                                <tr>
                                    <td>{{ $mov->fecha_movimiento }}</td>
                                    <td>{{ $mov->item_nombre ?? 'Item #' . $mov->id_item }}</td>
                                    <td>{{ $mov->cantidad }} {{ $mov->unidad_medida ?? '' }}</td>
                                    <td>{{ $mov->motivo ?: '-' }}</td>
                                    <td>#{{ $mov->id_responsable }}</td>
                                    <td><a class="btn" href="{{ route('inventory.movement-pdf', $mov->id_movimiento) }}" target="_blank">PDF</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div style="margin-top:16px;">{{ $movements->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
