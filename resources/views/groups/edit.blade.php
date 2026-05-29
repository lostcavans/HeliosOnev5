@extends('layouts.app')

@section('title', 'Editar grupo')
@section('module', 'Administración')

@section('content')
@php
    $availableUsers = collect($availableUsers ?? []);
    $currentMembers = collect($group->members ?? []);

    $memberName = function ($user) {
        return trim(($user->nom_user ?? '') . ' ' . ($user->apel_user ?? '')) ?: ('Usuario #' . ($user->id_user ?? '-'));
    };

    $selectedIds = $currentMembers
        ->pluck('id_user')
        ->map(fn($id) => (int) $id)
        ->values()
        ->all();
@endphp

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Editar grupo: {{ $group->nom_grup }}</h2>
            <p class="card-subtitle">Puede mantener miembros actuales o agregar bomberos/médicos sin grupo.</p>
        </div>

        <a class="btn" href="{{ route('groups.index') }}">Volver</a>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('groups.update', $group->id_grupo) }}">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <div class="field">
                    <label>Nombre del grupo</label>
                    <input name="nom_grup" required minlength="2" maxlength="50" value="{{ old('nom_grup', $group->nom_grup) }}">
                </div>

                <div class="field">
                    <label>Estado</label>
                    <select name="stat_grupo">
                        <option value="1" @selected((int) old('stat_grupo', $group->stat_grupo ?? 1) === 1)>Activo</option>
                        <option value="0" @selected((int) old('stat_grupo', $group->stat_grupo ?? 1) === 0)>Inactivo</option>
                    </select>
                </div>
            </div>

            <div class="field" style="margin-top:16px;">
                <label>Miembros del grupo</label>

                @if($availableUsers->isEmpty())
                    <div class="empty">No hay miembros disponibles para este grupo.</div>
                @else
                    <div class="check-list" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:10px;">
                        @foreach($availableUsers as $user)
                            @php
                                $isCurrent = in_array((int) $user->id_user, $selectedIds, true);
                            @endphp

                            <label style="display:flex;gap:10px;align-items:flex-start;padding:12px;border:1px solid rgba(255,255,255,.08);border-radius:14px;background:{{ $isCurrent ? 'rgba(63,155,105,.10)' : 'rgba(255,255,255,.035)' }};">
                                <input type="checkbox" name="members[]" value="{{ $user->id_user }}" @checked($isCurrent)>
                                <span>
                                    <strong>{{ $memberName($user) }}</strong><br>
                                    <span style="color:#94a3b8;">
                                        {{ $user->cargo->nom_cargo ?? 'Cargo no definido' }}
                                        @if(!empty($user->CI_user))
                                            · CI {{ $user->CI_user }}
                                        @endif
                                    </span>

                                    @if($isCurrent)
                                        <br><span class="badge badge-green" style="margin-top:6px;">Miembro actual</span>
                                    @else
                                        <br><span class="badge badge-blue" style="margin-top:6px;">Disponible sin grupo</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="inline-actions" style="margin-top:18px;">
                <button class="btn btn-primary" type="submit">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>
@endsection
