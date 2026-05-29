@extends('layouts.app')

@section('title', 'ABM de usuarios')
@section('module', 'Administración')

@push('head')
<style>
.user-photo-cell{display:flex;align-items:center;gap:12px;min-width:240px}.user-photo{width:46px;height:46px;min-width:46px;border-radius:14px;object-fit:cover;background:linear-gradient(135deg,rgba(184,58,58,.70),rgba(216,164,71,.70));border:1px solid rgba(255,255,255,.14);box-shadow:0 8px 18px rgba(0,0,0,.20)}.user-photo-placeholder{width:46px;height:46px;min-width:46px;border-radius:14px;background:linear-gradient(135deg,rgba(184,58,58,.70),rgba(216,164,71,.70));display:inline-flex;align-items:center;justify-content:center;color:#fff;font-weight:900;border:1px solid rgba(255,255,255,.14);box-shadow:0 8px 18px rgba(0,0,0,.20)}.user-name-block{min-width:0}.user-name-block strong,.user-name-block span{display:block}
.user-register-toolbar{margin-top:18px;display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap}
.user-register-toolbar .hint{color:#94a3b8;font-size:13px;line-height:1.45}
.user-register-panel[hidden]{display:none!important}
.user-register-panel{margin-top:18px;animation:userPanelIn .18s ease-out}
@keyframes userPanelIn{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:translateY(0)}}

.user-filter-card{margin-top:18px}
.user-filter-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr;gap:12px;align-items:end}
.user-filter-grid .field label{display:block;margin-bottom:6px;color:#cbd5e1;font-weight:800;font-size:13px}
.user-filter-grid input,.user-filter-grid select{width:100%}
.user-sort-link{color:inherit;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.user-sort-link:hover{color:#fca5a5}
.user-sort-mark{font-size:11px;color:#fca5a5}
@media(max-width:1100px){.user-filter-grid{grid-template-columns:1fr 1fr}}
@media(max-width:720px){.user-filter-grid{grid-template-columns:1fr}}

</style>
@endpush

@section('content')
@php
    $usersPaginator = null;
    if (isset($users) && $users instanceof \Illuminate\Contracts\Pagination\Paginator) { $usersPaginator = $users; $usersList = collect($users->items()); }
    elseif (isset($users) && $users instanceof \Illuminate\Support\Collection) { $usersList = $users; }
    elseif (isset($users) && is_array($users)) { $usersList = collect($users); }
    else { $usersList = collect(); }

    $isSuperAdmUser = function ($user) { $cargoName = mb_strtolower((string) ($user->cargo->nom_cargo ?? '')); $peso = (int) ($user->cargo->peso_acceso ?? 0); return $peso === 3 || str_contains($cargoName, 'super'); };
    $photoUrl = function ($user, $canSeeProtected) { $path = $user->foto_user ?? $user->foto_path ?? $user->photo ?? null; if (!$path || !$canSeeProtected) return null; if (str_starts_with((string)$path,'http://') || str_starts_with((string)$path,'https://')) return $path; return \Illuminate\Support\Facades\Route::has('users.photo') ? route('users.photo', $user->id_user) : null; };
    $initials = function ($fullName) { return collect(explode(' ', trim((string)$fullName)))->filter()->map(fn($part)=>mb_substr($part,0,1))->take(2)->join('') ?: 'U'; };
    $currentUserId = (int) (auth()->user()->id_user ?? 0);
    $openRegisterForm = $errors->any() || old('nom_user') || old('email_user') || old('CI_user');
    $filters = $filters ?? [
        'q' => request('q', ''),
        'cargo' => request('cargo', ''),
        'grupo' => request('grupo', ''),
        'turno' => request('turno', ''),
        'sort' => request('sort', 'nombre'),
        'direction' => request('direction', 'asc'),
    ];
    $sortUrl = function (string $field) use ($filters) {
        $currentSort = $filters['sort'] ?? 'nombre';
        $currentDirection = $filters['direction'] ?? 'asc';
        $nextDirection = ($currentSort === $field && $currentDirection === 'asc') ? 'desc' : 'asc';

        return route('users.index', array_merge(request()->query(), [
            'sort' => $field,
            'direction' => $nextDirection,
            'page' => null,
        ]));
    };
    $sortMark = function (string $field) use ($filters) {
        if (($filters['sort'] ?? 'nombre') !== $field) {
            return '';
        }

        return ($filters['direction'] ?? 'asc') === 'asc' ? '▲' : '▼';
    };
@endphp

<div class="grid grid-3">
    <div class="card metric-card"><div class="metric-icon">👥</div><div class="metric-label">Usuarios visibles</div><div class="metric-value">{{ $usersList->filter(fn($u) => is_object($u))->count() }}</div><div class="metric-help">Página actual.</div></div>
    <div class="card metric-card"><div class="metric-icon">✅</div><div class="metric-label">Activos</div><div class="metric-value">{{ $usersList->filter(fn($u) => is_object($u) && (int)($u->status_user ?? 0) === 1)->count() }}</div><div class="metric-help">Funcionarios activos.</div></div>
    <div class="card metric-card"><div class="metric-icon">🕘</div><div class="metric-label">Turnos cargados</div><div class="metric-value">{{ collect($shifts ?? [])->filter(fn($s) => is_object($s))->count() }}</div><div class="metric-help">Disponibles para asignación.</div></div>
</div>

<div class="card user-register-toolbar">
    <div>
        <h2 class="card-title" style="margin:0;">Funcionarios</h2>
        <div class="hint">El formulario de registro queda oculto para mantener limpia la vista principal.</div>
    </div>

    <button
        type="button"
        class="btn btn-primary"
        id="toggleUserRegisterForm"
        aria-controls="userRegisterPanel"
        aria-expanded="{{ $openRegisterForm ? 'true' : 'false' }}"
    >
        {{ $openRegisterForm ? 'Ocultar formulario' : 'Registrar usuario' }}
    </button>
</div>

<div
    class="card user-register-panel"
    id="userRegisterPanel"
    @if(!$openRegisterForm) hidden @endif
>
    <div class="card-header">
        <div>
            <h2 class="card-title">Registrar funcionario</h2>
            <p class="card-subtitle">Campos validados para evitar datos inconsistentes.</p>
        </div>
    </div>

    <div class="card-body">
        <form method="POST" enctype="multipart/form-data" action="{{ route('users.store') }}">
            @csrf
            @include('users._form_fields', ['user' => null, 'isEdit' => false, 'isSuper' => false])
            <div class="inline-actions" style="margin-top:18px;">
                <button class="btn btn-primary" type="submit" onclick="return confirm('Confirma que deseas registrar este funcionario?')">
                    Registrar usuario
                </button>
                <button class="btn" type="button" id="cancelUserRegisterForm">
                    Ocultar
                </button>
            </div>
        </form>
    </div>
</div>


<div class="card user-filter-card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Filtros de búsqueda</h2>
            <p class="card-subtitle">Busque por nombre, CI, correo, celular, cargo, grupo o turno.</p>
        </div>
    </div>

    <div class="card-body">
        <form method="GET" action="{{ route('users.index') }}">
            <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'nombre' }}">
            <input type="hidden" name="direction" value="{{ $filters['direction'] ?? 'asc' }}">

            <div class="user-filter-grid">
                <div class="field">
                    <label>Búsqueda</label>
                    <input
                        type="text"
                        name="q"
                        value="{{ $filters['q'] ?? '' }}"
                        placeholder="Nombre, apellido, CI, correo o celular"
                    >
                </div>

                <div class="field">
                    <label>Cargo</label>
                    <select name="cargo">
                        <option value="">Todos</option>
                        @foreach(($roles ?? []) as $role)
                            <option value="{{ $role->id_cargo }}" @selected((string)($filters['cargo'] ?? '') === (string)$role->id_cargo)>
                                {{ $role->nom_cargo }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label>Grupo</label>
                    <select name="grupo">
                        <option value="">Todos</option>
                        @foreach(($groups ?? []) as $group)
                            <option value="{{ $group->id_grupo }}" @selected((string)($filters['grupo'] ?? '') === (string)$group->id_grupo)>
                                {{ $group->nom_grup }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label>Turno</label>
                    <select name="turno">
                        <option value="">Todos</option>
                        @foreach(($shifts ?? []) as $shift)
                            <option value="{{ $shift->nombre }}" @selected((string)($filters['turno'] ?? '') === (string)$shift->nombre)>
                                {{ $shift->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label>Orden</label>
                    <select name="direction">
                        <option value="asc" @selected(($filters['direction'] ?? 'asc') === 'asc')>Ascendente</option>
                        <option value="desc" @selected(($filters['direction'] ?? 'asc') === 'desc')>Descendente</option>
                    </select>
                </div>
            </div>

            <div class="inline-actions" style="margin-top:14px;">
                <button type="submit" class="btn btn-primary">Filtrar</button>
                <a href="{{ route('users.index') }}" class="btn">Limpiar filtros</a>
            </div>
        </form>
    </div>
</div>

<div class="card" style="margin-top:18px;">
    <div class="card-header"><div><h2 class="card-title">Usuarios registrados</h2><p class="card-subtitle">Los datos del Super_ADM quedan protegidos. El Super_ADM no puede ser inactivado.</p></div></div>
    <div class="card-body">
        @if($usersList->isEmpty())
            <div class="empty">No hay usuarios cargados.</div>
        @else
            <div class="table-wrap"><table><thead><tr>
                <th><a class="user-sort-link" href="{{ $sortUrl('nombre') }}">Funcionario <span class="user-sort-mark">{{ $sortMark('nombre') }}</span></a></th>
                <th><a class="user-sort-link" href="{{ $sortUrl('ci') }}">CI <span class="user-sort-mark">{{ $sortMark('ci') }}</span></a></th>
                <th><a class="user-sort-link" href="{{ $sortUrl('cargo') }}">Cargo <span class="user-sort-mark">{{ $sortMark('cargo') }}</span></a></th>
                <th><a class="user-sort-link" href="{{ $sortUrl('turno') }}">Turno <span class="user-sort-mark">{{ $sortMark('turno') }}</span></a></th>
                <th><a class="user-sort-link" href="{{ $sortUrl('grupo') }}">Grupo <span class="user-sort-mark">{{ $sortMark('grupo') }}</span></a></th>
                <th><a class="user-sort-link" href="{{ $sortUrl('celular') }}">Celular <span class="user-sort-mark">{{ $sortMark('celular') }}</span></a></th>
                <th><a class="user-sort-link" href="{{ $sortUrl('estado') }}">Estado <span class="user-sort-mark">{{ $sortMark('estado') }}</span></a></th>
                <th>Acciones</th>
            </tr></thead><tbody>
            @foreach($usersList as $user)
                @continue(!is_object($user))
                @php
                    $fullName = $user->nombre_completo ?? trim(($user->nom_user ?? '') . ' ' . ($user->apel_user ?? ''));
                    $isSuper = $isSuperAdmUser($user);
                    $canSeeProtected = !$isSuper || $currentUserId === (int)($user->id_user ?? 0);
                    $img = $photoUrl($user, $canSeeProtected);
                    try { $firstGroup = $user->groups->first() ?? null; } catch (\Throwable $e) { $firstGroup = null; }
                @endphp
                <tr>
                    <td><div class="user-photo-cell">@if($img)<img class="user-photo" src="{{ $img }}" alt="{{ $fullName }}">@else<span class="user-photo-placeholder">{{ $initials($fullName) }}</span>@endif<span class="user-name-block"><strong>{{ $fullName ?: '-' }}</strong>@if($canSeeProtected)<span style="color:#94a3b8">{{ $user->email_user ?? '-' }}</span>@else<span class="badge badge-yellow">Datos protegidos</span>@endif</span></div></td>
                    <td>{{ $canSeeProtected ? ($user->CI_user ?? '-') : '••••••' }}</td>
                    <td>{{ $user->cargo->nom_cargo ?? '-' }}</td>
                    <td>{{ $canSeeProtected ? ($user->turno ?? '-') : '••••••' }}</td>
                    <td>{{ $canSeeProtected ? ($firstGroup->nom_grup ?? '-') : '••••••' }}</td>
                    <td>{{ $canSeeProtected ? ($user->cel_user ?? '-') : '••••••' }}</td>
                    <td><span class="badge {{ (int)($user->status_user ?? 0) === 1 ? 'badge-green' : 'badge-red' }}">{{ (int)($user->status_user ?? 0) === 1 ? 'Activo' : 'Inactivo' }}</span></td>
                    <td><div class="inline-actions">@if(!$isSuper || $currentUserId === (int)($user->id_user ?? 0))<a class="btn btn-blue" href="{{ route('users.edit', $user->id_user) }}">Editar</a>@else<span class="badge badge-gray">Protegido</span>@endif @if(!$isSuper && (int)($user->status_user ?? 0) === 1)<form method="POST" action="{{ route('users.destroy', $user->id_user) }}" onsubmit="return confirm('Confirma que deseas inactivar este usuario?')">@csrf @method('DELETE')<button class="btn" type="submit">Inactivar</button></form>@elseif($isSuper)<span class="badge badge-red">No inactivable</span>@endif</div></td>
                </tr>
            @endforeach
            </tbody></table></div>
            @if($usersPaginator && method_exists($usersPaginator, 'links'))<div style="margin-top:18px;">{{ $usersPaginator->links() }}</div>@endif
        @endif
    </div>
</div>

<script>
(function () {
    const panel = document.getElementById('userRegisterPanel');
    const toggle = document.getElementById('toggleUserRegisterForm');
    const cancel = document.getElementById('cancelUserRegisterForm');

    if (!panel || !toggle) {
        return;
    }

    function setOpen(open) {
        if (open) {
            panel.removeAttribute('hidden');
            toggle.setAttribute('aria-expanded', 'true');
            toggle.textContent = 'Ocultar formulario';
            setTimeout(function () {
                panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 50);
        } else {
            panel.setAttribute('hidden', 'hidden');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.textContent = 'Registrar usuario';
        }
    }

    toggle.addEventListener('click', function () {
        setOpen(panel.hasAttribute('hidden'));
    });

    cancel?.addEventListener('click', function () {
        setOpen(false);
    });
})();
</script>

@endsection
