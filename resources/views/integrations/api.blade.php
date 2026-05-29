@extends('layouts.app')
@section('title', 'Integración Helios API')
@section('module', 'Control')
@section('content')
@php
    $health = $health ?? null;
    $stats = $stats ?? null;
    $schema = $schema ?? null;
@endphp
<div class="grid grid-3">
    <div class="card metric-card"><div class="metric-icon">🔌</div><div class="metric-label">API</div><div class="metric-value" style="font-size:24px;">{{ config('helios.api.enabled') ? 'Activa' : 'Inactiva' }}</div><div class="metric-help">{{ config('helios.api.base_url') }}</div></div>
    <div class="card metric-card"><div class="metric-icon">⏱️</div><div class="metric-label">Timeout</div><div class="metric-value">{{ config('helios.api.timeout') }}</div><div class="metric-help">Segundos.</div></div>
    <div class="card metric-card"><div class="metric-icon">🔐</div><div class="metric-label">API Key</div><div class="metric-value" style="font-size:24px;">{{ config('helios.api.key') ? 'Configurada' : 'Falta' }}</div><div class="metric-help">Variable HELIOS_API_KEY.</div></div>
</div>
<div class="card" style="margin-top:18px;">
    <div class="card-header"><div><h2 class="card-title">Diagnóstico</h2><p class="card-subtitle">Pruebas de conexión con la API externa.</p></div></div>
    <div class="card-body">
        <div class="inline-actions">
            <a class="btn btn-primary" href="{{ \Illuminate\Support\Facades\Route::has('integrations.api.health') ? route('integrations.api.health') : '#' }}">Health</a>
            <a class="btn btn-blue" href="{{ \Illuminate\Support\Facades\Route::has('integrations.api.stats') ? route('integrations.api.stats') : '#' }}">Stats</a>
            <a class="btn" href="{{ \Illuminate\Support\Facades\Route::has('integrations.api.schema') ? route('integrations.api.schema') : '#' }}">Schema</a>
        </div>
        <pre style="white-space:pre-wrap;background:rgba(255,255,255,.06);padding:16px;border-radius:16px;margin-top:18px;overflow:auto;">{{ json_encode(['health'=>$health,'stats'=>$stats,'schema'=>$schema], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) }}</pre>
    </div>
</div>
@endsection
