<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Helios One v5') — Helios One v5</title>

    <link rel="stylesheet" href="{{ asset('assets/css/helios-theme.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/helios-notifications-sparks.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/helios-sidebar-loader.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/helios-sidebar-fix.css') }}">

    <style>
        /*
        |--------------------------------------------------------------------------
        | Topbar - usuário com foto
        |--------------------------------------------------------------------------
        */
        .topbar-user {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .topbar-avatar,
        .topbar-avatar-photo {
            width: 42px;
            height: 42px;
            min-width: 42px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, .16);
            box-shadow: 0 8px 18px rgba(0, 0, 0, .22);
        }

        .topbar-avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, rgba(185, 28, 28, .90), rgba(249, 115, 22, .88));
            color: #ffffff;
            font-size: 13px;
            font-weight: 900;
            letter-spacing: .04em;
            overflow: hidden;
        }

        .topbar-avatar-photo {
            display: block;
            object-fit: cover;
            background: rgba(15, 23, 42, .65);
        }

        .topbar-user-info {
            min-width: 0;
            display: flex;
            flex-direction: column;
            line-height: 1.15;
        }

        .topbar-user-info strong {
            max-width: 190px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .topbar-user-info span {
            max-width: 190px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /*
        |--------------------------------------------------------------------------
        | Modal de confirmação de logout
        |--------------------------------------------------------------------------
        */
        .logout-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 9998;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
            background: rgba(2, 6, 23, .72);
            backdrop-filter: blur(8px);
        }

        .logout-modal-backdrop.is-open {
            display: flex;
        }

        .logout-modal {
            width: min(100%, 430px);
            border-radius: 24px;
            border: 1px solid rgba(255, 255, 255, .12);
            background:
                linear-gradient(180deg, rgba(255,255,255,.07), rgba(255,255,255,.025)),
                rgba(15, 23, 42, .96);
            box-shadow: 0 28px 80px rgba(0, 0, 0, .50);
            overflow: hidden;
            color: #e5e7eb;
        }

        .logout-modal-header {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 20px 22px 14px;
        }

        .logout-modal-icon {
            width: 44px;
            height: 44px;
            min-width: 44px;
            border-radius: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(248, 113, 113, .13);
            border: 1px solid rgba(248, 113, 113, .26);
            color: #fecaca;
            font-size: 21px;
        }

        .logout-modal-title {
            margin: 0;
            font-size: 18px;
            font-weight: 900;
            line-height: 1.2;
        }

        .logout-modal-subtitle {
            margin: 4px 0 0;
            color: #94a3b8;
            font-size: 13px;
            line-height: 1.45;
        }

        .logout-modal-body {
            padding: 0 22px 18px;
            color: #cbd5e1;
            font-size: 14px;
            line-height: 1.55;
        }

        .logout-modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding: 16px 22px 22px;
            border-top: 1px solid rgba(255, 255, 255, .08);
            background: rgba(255, 255, 255, .025);
        }

        .logout-modal-btn {
            min-height: 40px;
            padding: 0 16px;
            border-radius: 14px;
            border: 1px solid rgba(255, 255, 255, .12);
            cursor: pointer;
            font-weight: 800;
        }

        .logout-modal-btn.cancel {
            color: #e5e7eb;
            background: rgba(255, 255, 255, .06);
        }

        .logout-modal-btn.cancel:hover {
            background: rgba(255, 255, 255, .10);
        }

        .logout-modal-btn.confirm {
            color: #ffffff;
            border-color: rgba(220, 38, 38, .36);
            background: linear-gradient(135deg, #991b1b, #dc2626 55%, #f97316);
            box-shadow: 0 14px 26px rgba(185, 28, 28, .25);
        }

        .logout-modal-btn.confirm:hover {
            filter: brightness(1.04);
        }

        @media (max-width: 720px) {
            .topbar-user-info {
                display: none;
            }

            .topbar-avatar,
            .topbar-avatar-photo {
                width: 38px;
                height: 38px;
                min-width: 38px;
            }

            .logout-modal-actions {
                flex-direction: column-reverse;
            }

            .logout-modal-btn {
                width: 100%;
            }
        }
    </style>

    @stack('head')

<style>
    .helios-notification-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 9998;
        background: rgba(2, 6, 23, .72);
        backdrop-filter: blur(4px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 18px;
    }

    .helios-notification-modal-backdrop.is-open {
        display: flex;
    }

    .helios-notification-modal {
        width: min(620px, 96vw);
        max-height: 86vh;
        overflow: auto;
        border-radius: 24px;
        background: linear-gradient(145deg, rgba(15,23,42,.98), rgba(30,41,59,.98));
        border: 1px solid rgba(248, 113, 113, .28);
        box-shadow: 0 28px 80px rgba(0,0,0,.42);
        color: #e5e7eb;
    }

    .helios-notification-modal-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        padding: 20px 22px 12px;
        border-bottom: 1px solid rgba(148, 163, 184, .18);
    }

    .helios-notification-modal-title {
        margin: 0;
        color: #f8fafc;
        font-size: 19px;
        font-weight: 950;
        line-height: 1.25;
    }

    .helios-notification-modal-meta {
        margin-top: 6px;
        color: #94a3b8;
        font-size: 12px;
        line-height: 1.35;
    }

    .helios-notification-modal-body {
        padding: 18px 22px 22px;
        color: #cbd5e1;
        line-height: 1.55;
        white-space: pre-line;
    }

    .helios-notification-modal-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        padding: 0 22px 20px;
    }

    .helios-notification-modal-close,
    .helios-notification-modal-x {
        border: 0;
        cursor: pointer;
    }

    .helios-notification-modal-x {
        width: 34px;
        height: 34px;
        border-radius: 999px;
        background: rgba(148, 163, 184, .16);
        color: #f8fafc;
        font-size: 20px;
        line-height: 1;
    }

    .helios-notification-modal-close {
        border-radius: 999px;
        padding: 10px 18px;
        background: #dc2626;
        color: #fff;
        font-weight: 900;
    }

    .helios-notification-open-modal {
        cursor: pointer;
    }
</style>

</head>
<body>
<div class="helios-loader" id="heliosPageLoader" aria-hidden="true">
    <div class="helios-loader-card">
        <div class="helios-loader-logo-wrap">
            <div class="helios-loader-logo-glow"></div>
            <img class="helios-loader-logo" src="{{ asset('assets/branding/bomberos-logo.png') }}" alt="Bomberos y Rescate">
        </div>
        <h2 class="helios-loader-title">Helios One <span>v5</span></h2>
        <p class="helios-loader-text">Cargando sistema operativo...</p>
        <div class="helios-loader-bar"></div>
    </div>
</div>

@php
    $currentUser = auth()->user();

    $userName = $currentUser
        ? trim(($currentUser->nom_user ?? '') . ' ' . ($currentUser->apel_user ?? ''))
        : 'Usuario';

    $userInitials = collect(explode(' ', trim($userName)))
        ->filter()
        ->map(fn($part) => mb_substr($part, 0, 1))
        ->take(2)
        ->join('');

    $cargoName = $currentUser->cargo->nom_cargo ?? 'Operador';

    /*
     * Foto do usuário no topbar.
     * Prioriza a rota users.photo para evitar erro 403 em /storage.
     */
    $userPhotoPath = $currentUser->foto_user
        ?? $currentUser->foto_path
        ?? $currentUser->photo
        ?? null;

    $userPhotoUrl = null;

    if ($currentUser && $userPhotoPath) {
        if (str_starts_with((string) $userPhotoPath, 'http://') || str_starts_with((string) $userPhotoPath, 'https://')) {
            $userPhotoUrl = $userPhotoPath;
        } elseif (\Illuminate\Support\Facades\Route::has('users.photo')) {
            $userPhotoUrl = route('users.photo', $currentUser->id_user);
        } else {
            $cleanPhotoPath = ltrim((string) $userPhotoPath, '/');
            $cleanPhotoPath = preg_replace('#^public/#', '', $cleanPhotoPath);
            $cleanPhotoPath = preg_replace('#^storage/#', '', $cleanPhotoPath);
            $userPhotoUrl = asset('storage/' . $cleanPhotoPath);
        }
    }

    $navItems = [
        ['label' => 'Dashboard', 'icon' => '🏠', 'route' => 'dashboard', 'active' => ['dashboard']],
        ['label' => 'Actividades', 'icon' => '🚨', 'route' => 'activities.index', 'active' => ['activities.*']],
        ['label' => 'Mapa', 'icon' => '🗺️', 'route' => 'maps.index', 'active' => ['maps.*', 'map.*']],
        ['label' => 'Monitoreo de Salud', 'icon' => '❤️', 'route' => 'health.index', 'active' => ['health.*']],
        ['label' => 'Usuarios', 'icon' => '👤', 'route' => 'users.index', 'active' => ['users.*']],
        ['label' => 'Grupos', 'icon' => '👥', 'route' => 'groups.index', 'active' => ['groups.*']],
        ['label' => 'Misiones', 'icon' => '🎯', 'route' => 'missions.index', 'active' => ['missions.*']],
        ['label' => 'Turnos', 'icon' => '🕘', 'route' => 'shifts.index', 'active' => ['shifts.*']],
        ['label' => 'Cargos', 'icon' => '🛡️', 'route' => 'roles.index', 'active' => ['roles.*']],
        ['label' => 'Inventario', 'icon' => '📦', 'route' => 'inventory.index', 'active' => ['inventory.*']],
        ['label' => 'Mantenimiento', 'icon' => '🔧', 'route' => 'maintenance.index', 'active' => ['maintenance.*']],
        ['label' => 'Gestor de Dispositivos', 'icon' => '📡', 'route' => 'device-assignments.index', 'active' => ['device-assignments.*', 'devices.*']],
        ['label' => 'Bitácora', 'icon' => '📜', 'route' => 'audit.index', 'active' => ['audit.*']],
        ['label' => 'Reportes', 'icon' => '📊', 'route' => 'reports.index', 'active' => ['reports.*']],
        ['label' => 'Avisos', 'icon' => '🔔', 'route' => 'notifications.index', 'active' => ['notifications.*']],
        ['label' => 'Backup', 'icon' => '☁️', 'route' => 'backups.index', 'active' => ['backups.*', 'backup.*']],
    ];

    $routeExists = fn($name) => \Illuminate\Support\Facades\Route::has($name);

    $isActive = function ($patterns) {
        foreach ($patterns as $pattern) {
            if (request()->routeIs($pattern)) {
                return true;
            }
        }

        return false;
    };

    try {
        $notificationItems = app(\App\Services\HeliosNotificationCenter::class)->visibleFor($currentUser, 8);
    } catch (\Throwable $e) {
        $notificationItems = collect();
    }

    $notificationCount = $notificationItems->count();
@endphp

<div class="helios-shell">
    <aside class="helios-sidebar">
        <div class="sidebar-brand">
            <img class="sidebar-brand-logo" src="{{ asset('assets/branding/bomberos-logo.png') }}" alt="Fundación Voluntaria de Bomberos y Rescate">
            <div class="sidebar-brand-title">Helios One <span>v5</span></div>
            <div class="sidebar-brand-subtitle">Plataforma de Gestión de Bomberos y Rescate</div>
        </div>

        <nav class="sidebar-nav">
            @foreach($navItems as $item)
                @if($routeExists($item['route']))
                    <a href="{{ route($item['route']) }}" class="sidebar-link {{ $isActive($item['active']) ? 'active' : '' }}">
                        <span class="sidebar-link-icon">{{ $item['icon'] }}</span>
                        <span class="sidebar-link-label">{{ $item['label'] }}</span>
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="sidebar-footer">
            <img class="sidebar-footer-logo" src="{{ asset('assets/branding/gamlp-logo.png') }}" alt="Gobierno Autónomo Municipal de La Paz">
            <div class="sidebar-footer-text">
                <strong>Versión 5.0.0</strong><br>
                Todos los derechos reservados a<br>
                GAMLPZ - La Paz, Bolivia
            </div>
        </div>
    </aside>

    <main class="helios-main">
        <header class="helios-topbar">
            <div class="topbar-title">
                <h1>@yield('title', 'Dashboard Operativo')</h1>
                <p>@yield('module', 'Helios One') · Sistema de gestión operativa</p>
            </div>

            <div class="helios-notification-wrap" data-helios-notifications>
                <button class="helios-notification-button" type="button" data-notification-toggle aria-expanded="false" aria-label="Abrir notificaciones">
                    🔔
                    @if($notificationCount > 0)
                        <span class="topbar-alert-dot">{{ $notificationCount > 9 ? '9+' : $notificationCount }}</span>
                    @endif
                </button>

                <div class="helios-notification-dropdown" data-notification-dropdown>
                    <div class="helios-notification-header">
                        <strong>Notificaciones</strong>
                        @if($routeExists('notifications.index'))
                            <a href="{{ route('notifications.index') }}">Ver todas</a>
                        @endif
                    </div>

                    <div class="helios-notification-list">
                        @forelse($notificationItems as $item)
                            <a class="helios-notification-item unread" href="{{ $item->url ?? ($routeExists('notifications.index') ? route('notifications.index') : '#') }}">
                                <span class="helios-notification-icon">{{ $item->icon ?? '🔔' }}</span>
                                <span class="helios-notification-content">
                                    <span class="helios-notification-title">{{ \Illuminate\Support\Str::limit($item->message ?? 'Notificación del sistema', 76) }}</span>
                                    <span class="helios-notification-text">
                                        {{ $item->detail ?? $item->title ?? 'Aviso del sistema' }}
                                    </span>
                                </span>
                                <span class="helios-notification-time">
                                    @php $created = $item->created_at ?? null; @endphp
                                    @if($created && is_object($created))
                                        {{ $created->diffForHumans() }}
                                    @else
                                        {{ $created ? \Illuminate\Support\Str::limit((string) $created, 10, '') : 'Ahora' }}
                                    @endif
                                </span>
                            </a>
                        @empty
                            <div class="helios-notification-empty">
                                No hay notificaciones pendientes.
                            </div>
                        @endforelse
                    </div>

                    @if($routeExists('notifications.index'))
                        <div class="helios-notification-footer">
                            
                        </div>
                    @endif
                </div>
            </div>

            <div class="topbar-user">
                @if($userPhotoUrl)
                    <img
                        class="topbar-avatar-photo"
                        src="{{ $userPhotoUrl }}"
                        alt="Foto de {{ $userName ?: 'usuario' }}"
                        onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';"
                    >
                    <div class="topbar-avatar" style="display:none;">{{ $userInitials ?: 'H' }}</div>
                @else
                    <div class="topbar-avatar">{{ $userInitials ?: 'H' }}</div>
                @endif

                <div class="topbar-user-info">
                    <strong>{{ $userName ?: 'Usuario' }}</strong>
                    <span>{{ $cargoName }}</span>
                </div>
            </div>

            @if($routeExists('logout'))
                <form method="POST" action="{{ route('logout') }}" id="logoutForm">
                    @csrf
                    <button class="topbar-icon-btn" type="button" id="logoutButton" title="Cerrar sesión">⏻</button>
                </form>
            @endif
        </header>

        <section class="helios-content">
            <div class="helios-page">
                @if(session('success'))
                    <div class="alert module-note" style="margin-bottom:18px;">
                        {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger" style="margin-bottom:18px;">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                @yield('content')
            </div>
        </section>

        <div class="helios-footer-mobile">
            Versión 5.0.0 · Todos los derechos reservados a GAMLPZ - La Paz, Bolivia
        </div>
    </main>
</div>

@if($routeExists('logout'))
    <div class="logout-modal-backdrop" id="logoutConfirmModal" aria-hidden="true">
        <div class="logout-modal" role="dialog" aria-modal="true" aria-labelledby="logoutModalTitle">
            <div class="logout-modal-header">
                <div class="logout-modal-icon">⏻</div>
                <div>
                    <h2 class="logout-modal-title" id="logoutModalTitle">¿Cerrar sesión?</h2>
                    <p class="logout-modal-subtitle">Confirma antes de salir del sistema.</p>
                </div>
            </div>

            <div class="logout-modal-body">
                ¿Está seguro de que desea cerrar su sesión en Helios One v5?
            </div>

            <div class="logout-modal-actions">
                <button class="logout-modal-btn cancel" type="button" id="logoutCancelButton">Cancelar</button>
                <button class="logout-modal-btn confirm" type="button" id="logoutConfirmButton">Sí, cerrar sesión</button>
            </div>
        </div>
    </div>
@endif

<script src="{{ asset('assets/js/helios-notifications.js') }}"></script>
<script src="{{ asset('assets/js/helios-loader.js') }}"></script>

<script>
    (function () {
        const logoutButton = document.getElementById('logoutButton');
        const logoutForm = document.getElementById('logoutForm');
        const modal = document.getElementById('logoutConfirmModal');
        const cancelButton = document.getElementById('logoutCancelButton');
        const confirmButton = document.getElementById('logoutConfirmButton');

        if (!logoutButton || !logoutForm || !modal || !cancelButton || !confirmButton) {
            return;
        }

        function openModal() {
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            confirmButton.focus();
        }

        function closeModal() {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            logoutButton.focus();
        }

        logoutButton.addEventListener('click', function () {
            openModal();
        });

        cancelButton.addEventListener('click', function () {
            closeModal();
        });

        confirmButton.addEventListener('click', function () {
            logoutForm.submit();
        });

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeModal();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && modal.classList.contains('is-open')) {
                closeModal();
            }
        });
    })();
</script>

@stack('scripts')

<div class="helios-notification-modal-backdrop" id="heliosNotificationModalBackdrop" aria-hidden="true">
    <div class="helios-notification-modal" role="dialog" aria-modal="true" aria-labelledby="heliosNotificationModalTitle">
        <div class="helios-notification-modal-header">
            <div>
                <h3 class="helios-notification-modal-title" id="heliosNotificationModalTitle">Notificación</h3>
                <div class="helios-notification-modal-meta" id="heliosNotificationModalMeta"></div>
            </div>

            <button type="button" class="helios-notification-modal-x" id="heliosNotificationModalX" aria-label="Cerrar">
                ×
            </button>
        </div>

        <div class="helios-notification-modal-body" id="heliosNotificationModalBody">
            Sin información.
        </div>

        <div class="helios-notification-modal-actions">
            <button type="button" class="helios-notification-modal-close" id="heliosNotificationModalClose">
                Cerrar
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    const backdrop = document.getElementById('heliosNotificationModalBackdrop');
    const titleEl = document.getElementById('heliosNotificationModalTitle');
    const metaEl = document.getElementById('heliosNotificationModalMeta');
    const bodyEl = document.getElementById('heliosNotificationModalBody');
    const closeBtn = document.getElementById('heliosNotificationModalClose');
    const closeX = document.getElementById('heliosNotificationModalX');

    if (!backdrop || !titleEl || !bodyEl) {
        return;
    }

    function cleanText(value) {
        return (value || '')
            .replace(/\s+/g, ' ')
            .replace(/Abrir centro de avisos/gi, '')
            .trim();
    }

    function openNotificationModal(data) {
        titleEl.textContent = cleanText(data.title) || 'Notificación';
        metaEl.textContent = cleanText(data.meta) || '';
        bodyEl.textContent = cleanText(data.body) || 'Sin información adicional.';

        backdrop.classList.add('is-open');
        backdrop.setAttribute('aria-hidden', 'false');

        setTimeout(function () {
            closeBtn?.focus();
        }, 50);
    }

    function closeNotificationModal() {
        backdrop.classList.remove('is-open');
        backdrop.setAttribute('aria-hidden', 'true');
    }

    function extractNotificationData(element) {
        const item = element.closest(
            '[data-notification-id], .notification-item, .helios-notification-item, .notif-item, .dropdown-notification, .notification-card, li, .dropdown-item'
        ) || element;

        const explicitTitle =
            element.getAttribute('data-title') ||
            item.getAttribute('data-title') ||
            item.querySelector('[data-title]')?.getAttribute('data-title');

        const explicitBody =
            element.getAttribute('data-body') ||
            item.getAttribute('data-body') ||
            item.getAttribute('data-message') ||
            item.querySelector('[data-body]')?.getAttribute('data-body') ||
            item.querySelector('[data-message]')?.getAttribute('data-message');

        const explicitMeta =
            element.getAttribute('data-meta') ||
            item.getAttribute('data-meta') ||
            item.querySelector('[data-meta]')?.getAttribute('data-meta');

        const titleFromDom =
            item.querySelector('.notification-title, .notif-title, .title, strong, b, h4, h5')?.textContent ||
            explicitTitle ||
            'Notificación';

        const bodyFromDom =
            explicitBody ||
            item.querySelector('.notification-message, .notif-message, .message, .description, .text, p')?.textContent ||
            item.textContent ||
            'Sin información adicional.';

        const metaFromDom =
            explicitMeta ||
            item.querySelector('.notification-date, .notif-date, .date, time, small')?.textContent ||
            '';

        return {
            title: titleFromDom,
            body: bodyFromDom,
            meta: metaFromDom
        };
    }

    function isNotificationElement(element) {
        if (!element) {
            return false;
        }

        const href = (element.getAttribute('href') || '').toLowerCase();
        const text = (element.textContent || '').toLowerCase();
        const className = (element.className || '').toString().toLowerCase();
        const parent = element.closest('.notification, .notifications, .notif, .topbar, .navbar, header, .dropdown-menu');

        if (!parent) {
            return false;
        }

        if (element.hasAttribute('data-notification-id') || element.closest('[data-notification-id]')) {
            return true;
        }

        if (className.includes('notification') || className.includes('notif')) {
            return true;
        }

        if (href.includes('notification') || href.includes('notificacion') || href.includes('avisos')) {
            return true;
        }

        if (text.includes('notificación') || text.includes('notificacion') || text.includes('aviso')) {
            return true;
        }

        return false;
    }

    document.addEventListener('click', function (event) {
        const clickable = event.target.closest('a, button, [role="button"]');

        if (!clickable || !isNotificationElement(clickable)) {
            return;
        }

        const text = cleanText(clickable.textContent);

        /*
         * No interceptar botones generales como campana que solo abren/cerran el dropdown
         * si no tienen información de una notificación concreta.
         */
        const hasNotificationData =
            clickable.hasAttribute('data-notification-id') ||
            clickable.closest('[data-notification-id]') ||
            clickable.getAttribute('data-title') ||
            clickable.getAttribute('data-body') ||
            clickable.closest('.notification-item, .helios-notification-item, .notif-item, .dropdown-notification, .notification-card, li, .dropdown-item');

        if (!hasNotificationData || text.length <= 2) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        openNotificationModal(extractNotificationData(clickable));
    }, true);

    closeBtn?.addEventListener('click', closeNotificationModal);
    closeX?.addEventListener('click', closeNotificationModal);

    backdrop.addEventListener('click', function (event) {
        if (event.target === backdrop) {
            closeNotificationModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && backdrop.classList.contains('is-open')) {
            closeNotificationModal();
        }
    });
})();
</script>

</body>
</html>
