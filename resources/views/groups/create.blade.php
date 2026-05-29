@extends('layouts.app')

@section('title', 'Nuevo grupo')
@section('module', 'Administración')

@section('content')
@php
    $availableUsers = collect($availableUsers ?? []);

    $memberName = function ($user) {
        return trim(($user->nom_user ?? '') . ' ' . ($user->apel_user ?? '')) ?: ('Usuario #' . ($user->id_user ?? '-'));
    };
@endphp

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Crear grupo operativo</h2>
            <p class="card-subtitle">Agregue bomberos o médicos activos que todavía no tengan grupo.</p>
        </div>

        <a class="btn" href="{{ route('groups.index') }}">Volver</a>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('groups.store') }}">
            @csrf

            <div class="field">
                <label>Nombre del grupo</label>
                <input name="nom_grup" required minlength="2" maxlength="50" value="{{ old('nom_grup') }}" placeholder="Ej.: Grupo Rescate 1">
            </div>

            <div class="field" style="margin-top:16px;">
                <label>Miembros disponibles</label>

                @if($availableUsers->isEmpty())
                    <div class="empty">No hay bomberos o médicos disponibles sin grupo.</div>
                @else
                    <div class="check-list" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:10px;">
                        @foreach($availableUsers as $user)
                            <label style="display:flex;gap:10px;align-items:flex-start;padding:12px;border:1px solid rgba(255,255,255,.08);border-radius:14px;background:rgba(255,255,255,.035);">
                                <input type="checkbox" name="members[]" value="{{ $user->id_user }}">
                                <span>
                                    <strong>{{ $memberName($user) }}</strong><br>
                                    <span style="color:#94a3b8;">
                                        {{ $user->cargo->nom_cargo ?? 'Cargo no definido' }}
                                        @if(!empty($user->CI_user))
                                            · CI {{ $user->CI_user }}
                                        @endif
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="inline-actions" style="margin-top:18px;">
                <button class="btn btn-primary" type="submit">Guardar grupo</button>
            </div>
        </form>
    </div>
</div>
@endsection
