@extends('layouts.app')

@section('title', isset($editingItem) ? 'Editar inventario' : 'Registrar inventario')
@section('module', 'Inventario')

@section('content')
@php
    $editing = isset($editingItem) ? $editingItem : null;
    $isEditing = (bool) $editing;
    $type = $type ?? 'general';
    $isSpecialized = $type === 'specialized';
    $categories = collect($categories ?? []);
    $action = $isEditing ? route('inventory.update', $editing->id_item) : route('inventory.store');
@endphp

@if($errors->any())
    <div class="alert alert-danger" style="margin-bottom:18px;">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">
                {{ $isEditing ? 'Editar item' : ($isSpecialized ? 'Registrar equipo especializado' : 'Registrar item general') }}
            </h2>
            <p class="card-subtitle">
                {{ $isSpecialized ? 'Las categorías de BD/API se usan solo en equipos especializados.' : 'Items generales no usan categorías de BD/API.' }}
            </p>
        </div>
        <a class="btn" href="{{ route('inventory.index', ['tab' => $isSpecialized ? 'specialized' : 'general']) }}">Volver</a>
    </div>

    <div class="card-body">
        <form method="POST" enctype="multipart/form-data" action="{{ $action }}">
            @csrf
            @if($isEditing)
                @method('PUT')
            @endif

            <input type="hidden" name="inventory_mode" value="{{ $isSpecialized ? 'specialized' : 'general' }}">

            <div class="form-grid">
                @if(!$isSpecialized)
                    <div class="field">
                        <label>Tipo</label>
                        <select name="id_tipo_inventario" required>
                            @php $selectedType = (int) old('id_tipo_inventario', $editing->id_tipo_inventario ?? 1); @endphp
                            <option value="1" @selected($selectedType === 1)>Item general</option>
                            <option value="3" @selected($selectedType === 3)>Repuesto</option>
                        </select>
                    </div>
                @else
                    <div class="field">
                        <label>Categoría especializada</label>
                        <select name="id_categoria" required>
                            <option value="">Seleccione categoría</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id_categoria }}" @selected((string)old('id_categoria', $editing->id_categoria ?? '') === (string)$category->id_categoria)>
                                    {{ $category->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="field">
                    <label>Nombre</label>
                    <input name="nombre" maxlength="100" required value="{{ old('nombre', $editing->nombre ?? '') }}">
                </div>

                <div class="field">
                    <label>Unidad de medida</label>
                    <input name="unidad_medida" maxlength="20" required value="{{ old('unidad_medida', $editing->unidad_medida ?? ($isSpecialized ? 'unidad' : 'unidad')) }}">
                </div>

                @if(!$isSpecialized)
                    <div class="field">
                        <label>Cantidad inicial / actual</label>
                        <input type="number" name="cantidad" min="0" required value="{{ old('cantidad', $editing->cantidad ?? 1) }}">
                    </div>
                @else
                    <div class="field">
                        <label>Cantidad</label>
                        <input type="number" value="1" disabled>
                        <small style="color:#94a3b8;">Los equipos especializados se controlan unidad por unidad.</small>
                    </div>

                    <div class="field">
                        <label>Estado del equipo</label>
                        @php $estado = old('estado_equipo', $editing->estado_equipo ?? 'no_calibrado'); @endphp
                        <select name="estado_equipo" required>
                            <option value="disponible" @selected($estado === 'disponible')>Disponible</option>
                            <option value="no_calibrado" @selected($estado === 'no_calibrado')>No calibrado</option>
                            <option value="mantenimiento" @selected($estado === 'mantenimiento')>Mantenimiento</option>
                            <option value="danado" @selected($estado === 'danado')>Dañado</option>
                            <option value="en_observacion" @selected($estado === 'en_observacion')>En observación</option>
                        </select>
                    </div>
                @endif

                <div class="field">
                    <label>Stock mínimo</label>
                    <input type="number" name="minimo_stock" min="0" value="{{ old('minimo_stock', $editing->minimo_stock ?? '') }}">
                </div>

                <div class="field">
                    <label>Ubicación</label>
                    <input name="ubicacion" maxlength="50" value="{{ old('ubicacion', $editing->ubicacion ?? '') }}">
                </div>

                @if($isSpecialized)
                    <div class="field">
                        <label>Próximo mantenimiento</label>
                        <input type="date" name="proximo_mantenimiento" value="{{ old('proximo_mantenimiento', $editing->proximo_mantenimiento ?? '') }}">
                    </div>
                    <div class="field" style="align-self:center;">
                        <label style="display:flex; gap:8px; align-items:center; margin-top:24px;">
                            <input type="checkbox" name="mantenimiento_programado" value="1" @checked(old('mantenimiento_programado', $editing->mantenimiento_programado ?? false))>
                            Mantenimiento programado
                        </label>
                    </div>
                @endif

                <div class="field">
                    <label>Foto</label>
                    <input type="file" name="foto_item" accept="image/*">
                </div>

                <div class="field" style="grid-column:1/-1;">
                    <label>Descripción</label>
                    <textarea name="descripcion" rows="4">{{ old('descripcion', $editing->descripcion ?? '') }}</textarea>
                </div>
            </div>

            <div class="inline-actions" style="margin-top:18px;">
                <button class="btn btn-primary" type="submit">{{ $isEditing ? 'Guardar cambios' : 'Registrar' }}</button>
                <a class="btn" href="{{ route('inventory.index', ['tab' => $isSpecialized ? 'specialized' : 'general']) }}">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection
