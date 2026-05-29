@extends('layouts.app')
@section('title', 'Nuevo usuario')
@section('module', 'Administración')
@section('content')
<div class="card">
    <div class="card-header"><div><h2 class="card-title">Registrar funcionario</h2><p class="card-subtitle">Campos validados para evitar datos inconsistentes.</p></div><a class="btn" href="{{ route('users.index') }}">Volver</a></div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data" action="{{ route('users.store') }}">
            @csrf
            @include('users._form_fields', ['user' => null, 'isEdit' => false, 'isSuper' => false])
            <div class="inline-actions" style="margin-top:18px;"><button class="btn btn-primary" type="submit" onclick="return confirm('Confirma que deseas registrar este funcionario?')">Registrar usuario</button></div>
        </form>
    </div>
</div>
@endsection
