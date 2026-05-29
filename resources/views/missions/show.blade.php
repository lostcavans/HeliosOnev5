@extends('layouts.app')

@section('title', 'Detalle de misión')
@section('module', 'Operación')

@section('content')
@php
    $mission = $mission ?? null;
@endphp

@if(!$mission)
    <div class="card"><div class="card-body"><div class="empty">Misión no encontrada.</div></div></div>
@else
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">{{ $mission->cod_mis ?? 'Misión' }}</h2>
                <p class="card-subtitle">{{ $mission->nom_mis ?? 'Detalle operativo' }}</p>
            </div>

            <div>
                @if((int)($mission->stat_mis ?? 0) === 1)
                    <span class="badge badge-red">Activa</span>
                @else
                    <span class="badge badge-green">Concluida</span>
                @endif
            </div>
        </div>

        <div class="card-body">
            <div class="grid grid-3">
                <div class="card metric-card">
                    <div class="metric-label">Tipo</div>
                    <div class="metric-value" style="font-size:22px;">{{ $mission->tipo_mis ?? '-' }}</div>
                </div>

                <div class="card metric-card">
                    <div class="metric-label">Prioridad</div>
                    <div class="metric-value" style="font-size:22px;">{{ $mission->nivel_mis ?? '-' }}</div>
                </div>

                <div class="card metric-card">
                    <div class="metric-label">Grupo</div>
                    <div class="metric-value" style="font-size:22px;">{{ $mission->group->nom_grup ?? $mission->grupo->nom_grup ?? '-' }}</div>
                </div>
            </div>

            <div class="field" style="margin-top:18px;">
                <label>Descripción</label>
                <div class="card" style="padding:16px;">{{ $mission->des_mis ?? '-' }}</div>
            </div>

            <div class="grid grid-2" style="margin-top:18px;">
                <div class="field">
                    <label>Inicio</label>
                    <div>{{ $mission->fec_mis ?? '-' }}</div>
                </div>

                <div class="field">
                    <label>Finalización</label>
                    <div>{{ $mission->fin_mis ?? '-' }}</div>
                </div>
            </div>

            <div class="inline-actions" style="margin-top:18px;">
                <a class="btn" href="{{ route('missions.index') }}">Volver</a>

                @if((int)($mission->stat_mis ?? 0) === 1 && \Illuminate\Support\Facades\Route::has('missions.close'))
                    <form method="POST" action="{{ route('missions.close', $mission) }}" onsubmit="return confirm('¿Confirma finalizar esta misión?')">
                        @csrf
                        <button class="btn btn-primary" type="submit">Finalizar misión</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endif
@endsection
