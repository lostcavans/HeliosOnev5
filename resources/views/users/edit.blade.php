@extends('layouts.app')

@section('title', 'Editar usuario')
@section('module', 'Administración')

@section('content')
@php
    $cargoName = mb_strtolower((string)($user->cargo->nom_cargo ?? ''));
    $isSuper = ((int)($user->cargo->peso_acceso ?? 0) === 3) || str_contains($cargoName, 'super');
    $currentUserId = (int)(auth()->user()->id_user ?? 0);
    $isOwnProfile = $currentUserId === (int)($user->id_user ?? 0);
    $protected = $isSuper && !$isOwnProfile;
    $photoPath = $user->foto_user ?? $user->foto_path ?? $user->photo ?? null;
    $photoUrl = null;
    if ($photoPath && !$protected) {
        if (str_starts_with((string)$photoPath, 'http://') || str_starts_with((string)$photoPath, 'https://')) $photoUrl = $photoPath;
        elseif(\Illuminate\Support\Facades\Route::has('users.photo')) $photoUrl = route('users.photo', $user->id_user);
    }
@endphp

@if($protected)
    <div class="card">
        <div class="card-header"><div><h2 class="card-title">Usuario protegido</h2><p class="card-subtitle">La información del Super_ADM solo muestra nombre y cargo.</p></div></div>
        <div class="card-body">
            <div class="grid grid-2">
                <div class="card"><div class="card-body"><div class="metric-label">Nombre</div><div class="metric-value" style="font-size:28px;">{{ trim(($user->nom_user ?? '') . ' ' . ($user->apel_user ?? '')) }}</div></div></div>
                <div class="card"><div class="card-body"><div class="metric-label">Cargo</div><div class="metric-value" style="font-size:28px;">{{ $user->cargo->nom_cargo ?? 'Super_ADM' }}</div></div></div>
            </div>
            <div class="inline-actions" style="margin-top:18px;"><a class="btn" href="{{ route('users.index') }}">Volver</a></div>
        </div>
    </div>
@else
    <div class="card">
        <div class="card-header">
            <div><h2 class="card-title">Editar funcionario</h2><p class="card-subtitle">{{ $isSuper ? 'El Super_ADM puede editar su ficha, pero no puede ser inactivado.' : 'Actualiza la información del funcionario seleccionado.' }}</p></div>
            <a class="btn" href="{{ route('users.index') }}">Volver</a>
        </div>
        <div class="card-body">
            @if($photoUrl)
                <div style="margin-bottom:18px;display:flex;align-items:center;gap:14px;"><img src="{{ $photoUrl }}" alt="Foto usuario" style="width:86px;height:86px;object-fit:cover;border-radius:20px;border:1px solid rgba(255,255,255,.14);"><div><strong>{{ trim(($user->nom_user ?? '') . ' ' . ($user->apel_user ?? '')) }}</strong><br><span style="color:#94a3b8">{{ $user->cargo->nom_cargo ?? '-' }}</span></div></div>
            @endif
            <form method="POST" enctype="multipart/form-data" action="{{ route('users.update', $user->id_user) }}">
                @csrf
                @method('PUT')
                @include('users._form_fields', ['user' => $user, 'isEdit' => true, 'isSuper' => $isSuper])
                <div class="field" style="margin-top:14px;"><label>Observaciones de estado</label><textarea name="status_observaciones" placeholder="Motivo de inactivación o nota administrativa">{{ old('status_observaciones', $user->status_observaciones) }}</textarea></div>
                <div class="inline-actions" style="margin-top:18px;"><button class="btn btn-primary" type="submit">Guardar cambios</button>@if($isSuper)<span class="badge badge-red">Super_ADM no inactivable</span>@endif</div>
            </form>
            @if(!$isSuper && (int)($user->status_user ?? 0) === 1)
                <form method="POST" action="{{ route('users.destroy', $user->id_user) }}" style="margin-top:12px;" onsubmit="return confirm('Confirma que deseas inactivar este usuario?')">@csrf @method('DELETE')<button class="btn" type="submit">Inactivar usuario</button></form>
            @endif
        </div>
    </div>
@endif
@endsection
