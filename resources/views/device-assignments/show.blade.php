
@extends('layouts.app')

@section('title', 'Detalle de asignación')
@section('module', 'Recursos')

@section('content')
@php
    $assignment = $assignment ?? null;
    $user = $assignment->user ?? null;
    $item = $assignment->item ?? null;

    $userName = trim((string)(($user->nom_user ?? '') . ' ' . ($user->apel_user ?? '')));
    $userName = $userName !== '' ? $userName : ('Usuario #' . ($assignment->id_user ?? '-'));

    $deviceName = $item->nombre ?? ('Dispositivo #' . ($assignment->id_item ?? '-'));
@endphp

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Detalle de asignación #{{ $assignment->id_asignacion ?? '-' }}</h2>
            <p class="card-subtitle">Información del usuario, dispositivo y archivos generados.</p>
        </div>

        <a class="btn" href="{{ route('device-assignments.index') }}">Volver</a>
    </div>

    <div class="card-body">
        <div class="form-grid">
            <div class="field">
                <label>Usuario</label>
                <input value="{{ $userName }}" readonly>
            </div>

            <div class="field">
                <label>Dispositivo</label>
                <input value="{{ $deviceName }}" readonly>
            </div>

            <div class="field">
                <label>Estado</label>
                <input value="{{ $assignment->estado ?? '-' }}" readonly>
            </div>

            <div class="field">
                <label>Fecha de asignación</label>
                <input value="{{ $assignment->fecha_asignacion ?? '-' }}" readonly>
            </div>

            <div class="field" style="grid-column:1/-1;">
                <label>Observaciones</label>
                <textarea readonly rows="3">{{ $assignment->observaciones ?? '' }}</textarea>
            </div>
        </div>

        <div class="inline-actions" style="margin-top:18px;">
            <a class="btn btn-primary" target="deviceAssignmentDownloadFrame" href="{{ route('device-assignments.download-ino', $assignment->id_asignacion) }}">
                Descargar .INO
            </a>

            <a class="btn" target="deviceAssignmentDownloadFrame" href="{{ route('device-assignments.pdf', $assignment->id_asignacion) }}">
                Descargar PDF
            </a>
        </div>
    </div>
</div>

<iframe name="deviceAssignmentDownloadFrame" src="about:blank" style="display:none;width:0;height:0;border:0;"></iframe>
@endsection
