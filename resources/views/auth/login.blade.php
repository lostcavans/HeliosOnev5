<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Helios One v5 — Login</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <style>
        :root {
            --bg-1: #050913;
            --bg-2: #0b1322;
            --card-bg: rgba(14, 23, 38, .88);
            --card-border: rgba(255,255,255,.10);
            --text: #f8fafc;
            --muted: #a5b4c8;
            --gold: #fcd34d;
            --red-1: #991b1b;
            --red-2: #dc2626;
            --orange-1: #f97316;
            --yellow-1: #fbbf24;
            --danger: #fecaca;
            --shadow: 0 28px 80px rgba(0,0,0,.52);
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            min-height: 100%;
            font-family: Inter, "Segoe UI", Arial, sans-serif;
            color: var(--text);
            background: linear-gradient(135deg, var(--bg-1) 0%, var(--bg-2) 52%, #111827 100%);
            overflow: hidden auto;
        }

        .page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px 18px;
            position: relative;
            overflow: hidden;
            isolation: isolate;
            background:
                radial-gradient(circle at 18% 88%, rgba(153, 27, 27, .18), transparent 30%),
                radial-gradient(circle at 82% 18%, rgba(249, 115, 22, .11), transparent 25%),
                linear-gradient(135deg, var(--bg-1) 0%, var(--bg-2) 52%, #111827 100%);
        }

        /*
         * Canvas com brasas reais, aleatórias e não repetitivas.
         * Fica no main.page, atrás do card.
         */
        .embers-canvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: -2;
            pointer-events: none;
        }

        /*
         * Base de calor suave no rodapé da página.
         * Menos intensa que a versão anterior.
         */
        .page::before {
            content: "";
            position: absolute;
            left: 50%;
            bottom: -130px;
            width: min(1320px, 120vw);
            height: 50vh;
            transform: translateX(-50%);
            z-index: -3;
            pointer-events: none;
            background:
                radial-gradient(ellipse at 12% 100%, rgba(153, 27, 27, .30), transparent 32%),
                radial-gradient(ellipse at 28% 96%, rgba(220, 38, 38, .28), transparent 34%),
                radial-gradient(ellipse at 46% 100%, rgba(249, 115, 22, .25), transparent 34%),
                radial-gradient(ellipse at 60% 96%, rgba(251, 191, 36, .14), transparent 30%),
                radial-gradient(ellipse at 76% 100%, rgba(249, 115, 22, .22), transparent 32%),
                radial-gradient(ellipse at 92% 96%, rgba(153, 27, 27, .24), transparent 30%);
            filter: blur(28px);
            opacity: .70;
            animation: heatGlow 7s ease-in-out infinite;
        }

        .login-card {
            width: min(100%, 480px);
            position: relative;
            border-radius: 30px;
            overflow: hidden;
            background:
                linear-gradient(180deg, rgba(255,255,255,.060), rgba(255,255,255,.025)),
                var(--card-bg);
            border: 1px solid var(--card-border);
            backdrop-filter: blur(14px);
            box-shadow: var(--shadow);
        }

        .login-card::before {
            content: "";
            position: absolute;
            inset: 0 0 auto 0;
            height: 4px;
            background:
                linear-gradient(90deg, var(--red-1), var(--red-2), var(--orange-1), var(--yellow-1), var(--orange-1), var(--red-2));
            background-size: 220% 100%;
            animation: topBarFire 5s linear infinite;
            z-index: 3;
        }

        .login-card::after {
            content: "";
            position: absolute;
            inset: 0;
            pointer-events: none;
            background:
                radial-gradient(circle at 50% 100%, rgba(249, 115, 22, .08), transparent 38%),
                linear-gradient(180deg, rgba(15,23,42,.22), rgba(15,23,42,.08));
            z-index: 0;
        }

        .login-inner {
            padding: 30px 30px 24px;
            position: relative;
            z-index: 2;
        }

        .brand-top {
            text-align: center;
            margin-bottom: 16px;
        }

        .main-logo {
            display: block;
            width: 124px;
            height: 124px;
            margin: 0 auto 14px;
            object-fit: contain;
            filter: drop-shadow(0 10px 24px rgba(0,0,0,.34));
        }

        .system-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--gold);
            font-size: 12px;
            font-weight: 900;
            letter-spacing: .13em;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .brand-top h1 {
            margin: 0;
            font-size: 30px;
            line-height: 1.08;
            letter-spacing: -.04em;
            text-shadow: 0 5px 18px rgba(0,0,0,.45);
        }

        .brand-top p {
            margin: 10px auto 0;
            max-width: 360px;
            color: #c2ccdb;
            font-size: 14px;
            line-height: 1.5;
            text-shadow: 0 4px 12px rgba(0,0,0,.42);
        }

        .title-wrap {
            margin: 22px 0 22px;
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,.13);
            background:
                linear-gradient(180deg, rgba(255,255,255,.065), rgba(255,255,255,.030)),
                rgba(8, 17, 31, .58);
            box-shadow:
                inset 0 1px 0 rgba(255,255,255,.05),
                0 10px 22px rgba(0,0,0,.16);
            backdrop-filter: blur(4px);
        }

        .login-title {
            padding: 17px 20px;
            text-align: center;
            font-size: 21px;
            font-weight: 900;
            letter-spacing: .01em;
            text-transform: uppercase;
            text-shadow: 0 7px 18px rgba(0,0,0,.45);
        }

        .login-title .title-icon {
            color: var(--gold);
            margin-right: 8px;
            font-size: 18px;
        }

        .flash,
        .error-box {
            margin-bottom: 16px;
            padding: 13px 15px;
            border-radius: 16px;
            border: 1px solid transparent;
            font-size: 13.5px;
            line-height: 1.45;
        }

        .flash {
            background: rgba(34, 197, 94, .12);
            border-color: rgba(34, 197, 94, .28);
            color: #bbf7d0;
        }

        .error-box {
            background: rgba(248, 113, 113, .12);
            border-color: rgba(248, 113, 113, .28);
            color: var(--danger);
        }

        .form-grid {
            display: grid;
            gap: 15px;
        }

        .field {
            display: grid;
            gap: 8px;
        }

        .field label {
            font-size: 13px;
            font-weight: 800;
            color: #f1f5f9;
            text-shadow: 0 4px 12px rgba(0,0,0,.42);
        }

        .field input {
            width: 100%;
            height: 52px;
            padding: 0 16px;
            border-radius: 17px;
            border: 1px solid rgba(255,255,255,.18);
            background: rgba(241, 245, 249, .92);
            color: #0f172a;
            outline: none;
            transition: .18s ease;
            backdrop-filter: blur(6px);
        }

        .field input::placeholder {
            color: #64748b;
        }

        .field input:focus {
            border-color: rgba(251, 191, 36, .70);
            box-shadow: 0 0 0 4px rgba(251, 191, 36, .16);
            background: rgba(255,255,255,.96);
        }

        .password-wrap {
            position: relative;
        }

        .password-wrap input {
            padding-right: 58px;
        }

        .password-toggle {
            position: absolute;
            top: 50%;
            right: 11px;
            transform: translateY(-50%);
            width: 36px;
            height: 36px;
            border-radius: 13px;
            border: 1px solid rgba(15,23,42,.10);
            background: rgba(255,255,255,.24);
            color: #0f172a;
            cursor: pointer;
        }

        .field-error {
            min-height: 16px;
            color: var(--danger);
            font-size: 12px;
            font-weight: 800;
        }

        .remember-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            color: #d4dce8;
            font-size: 13px;
            text-shadow: 0 4px 12px rgba(0,0,0,.42);
        }

        .remember {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .remember input {
            width: 16px;
            height: 16px;
            accent-color: var(--orange-1);
        }

        .secure-note {
            color: var(--gold);
            font-weight: 800;
        }

        .btn-login {
            width: 100%;
            min-height: 54px;
            margin-top: 4px;
            border: none;
            border-radius: 18px;
            color: white;
            font-size: 15px;
            font-weight: 900;
            letter-spacing: .015em;
            cursor: pointer;
            background: linear-gradient(135deg, var(--red-1), var(--red-2) 36%, var(--orange-1) 76%);
            box-shadow: 0 18px 34px rgba(185, 28, 28, .36);
            transition: .18s ease;
        }

        .btn-login:hover {
            transform: translateY(-1px);
            filter: brightness(1.03);
            box-shadow: 0 22px 38px rgba(185, 28, 28, .42);
        }

        .footer {
            margin-top: 22px;
            padding-top: 16px;
            border-top: 1px solid rgba(255,255,255,.10);
            text-align: center;
            color: #c2ccdb;
            font-size: 12px;
            line-height: 1.5;
            text-shadow: 0 4px 12px rgba(0,0,0,.42);
        }

        .footer-row {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .footer-logo {
            width: 22px;
            height: 22px;
            object-fit: contain;
            vertical-align: middle;
            filter: drop-shadow(0 4px 10px rgba(0,0,0,.24));
        }

        .footer strong {
            color: #f8fafc;
        }

        @keyframes heatGlow {
            0%, 100% {
                transform: translateX(-50%) translateY(0) scaleY(.98);
                opacity: .55;
            }
            50% {
                transform: translateX(-50%) translateY(-16px) scaleY(1.06);
                opacity: .76;
            }
        }

        @keyframes topBarFire {
            0% { background-position: 0% 0; }
            100% { background-position: 220% 0; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation: none !important;
                transition: none !important;
            }

            .embers-canvas {
                display: none !important;
            }
        }

        @media (max-width: 540px) {
            .login-inner {
                padding: 26px 20px 22px;
            }

            .main-logo {
                width: 106px;
                height: 106px;
            }

            .brand-top h1 {
                font-size: 26px;
            }

            .login-title {
                font-size: 19px;
            }
        }
    </style>
</head>
<body>
@php
    $bomberosLogo = asset('assets/branding/bomberos-logo.png');
    $gamlpLogo = asset('assets/branding/gamlp-logo.png');
@endphp

<main class="page">
    <canvas id="embersCanvas" class="embers-canvas" aria-hidden="true"></canvas>

    <section class="login-card">
        <div class="login-inner">
            <div class="brand-top">
                <img
                    class="main-logo"
                    src="{{ $bomberosLogo }}"
                    alt="Logo Bomberos"
                    onerror="this.style.display='none';"
                >

                <div class="system-badge">Sistema institucional</div>
                <h1>Helios One v5</h1>
                <p>Plataforma operativa para bomberos y gestión de emergencias.</p>
            </div>

            <div class="title-wrap">
                <div class="login-title">
                    <span class="title-icon">◆</span> Iniciar sesión
                </div>
            </div>

            @if (session('success'))
                <div class="flash">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="error-box">
                    <strong>No fue posible iniciar sesión.</strong>
                    <div style="margin-top:6px;">{{ $errors->first() }}</div>
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" id="loginForm" novalidate>
                @csrf

                <input type="hidden" name="email" id="hidden_email" value="{{ old('email', old('email_user', old('login', old('usuario')))) }}">
                <input type="hidden" name="email_user" id="hidden_email_user" value="{{ old('email_user', old('email', old('login', old('usuario')))) }}">
                <input type="hidden" name="login" id="hidden_login" value="{{ old('login', old('email', old('email_user', old('usuario')))) }}">
                <input type="hidden" name="usuario" id="hidden_usuario" value="{{ old('usuario', old('email', old('email_user', old('login')))) }}">
                <input type="hidden" name="pass_user" id="hidden_pass_user">

                <div class="form-grid">
                    <div class="field">
                        <label for="identity">Usuario / Correo</label>
                        <input
                            id="identity"
                            type="text"
                            value="{{ old('email', old('email_user', old('login', old('usuario')))) }}"
                            placeholder="Ingresa tu usuario o correo"
                            autocomplete="username"
                            required
                        >
                        <div class="field-error" id="identityError"></div>
                    </div>

                    <div class="field">
                        <label for="password_visible">Contraseña</label>
                        <div class="password-wrap">
                            <input
                                id="password_visible"
                                type="password"
                                name="password"
                                placeholder="Ingresa tu contraseña"
                                autocomplete="current-password"
                                required
                            >
                            <button class="password-toggle" type="button" id="togglePassword" aria-label="Mostrar u ocultar contraseña">👁</button>
                        </div>
                        <div class="field-error" id="passwordError"></div>
                    </div>

                    <div class="remember-row">
                        <label class="remember">
                            <input type="checkbox" name="remember" value="1">
                            Mantener sesión iniciada
                        </label>

                        <span class="secure-note">Acceso seguro</span>
                    </div>

                    <button class="btn-login" type="submit">Ingresar al sistema</button>
                </div>
            </form>

            <div class="footer">
                <div class="footer-row">
                    <img
                        class="footer-logo"
                        src="{{ $gamlpLogo }}"
                        alt="Logo GAMLP"
                        onerror="this.style.display='none';"
                    >
                    <strong>GAMLPZ - La Paz, Bolivia</strong>
                </div>
                <div>Todos los derechos reservados · Helios One v5</div>
            </div>
        </div>
    </section>
</main>

<script>
    (function () {
        const form = document.getElementById('loginForm');
        const identity = document.getElementById('identity');
        const password = document.getElementById('password_visible');
        const passUser = document.getElementById('hidden_pass_user');

        const mirrors = [
            document.getElementById('hidden_email'),
            document.getElementById('hidden_email_user'),
            document.getElementById('hidden_login'),
            document.getElementById('hidden_usuario')
        ];

        const identityError = document.getElementById('identityError');
        const passwordError = document.getElementById('passwordError');
        const toggle = document.getElementById('togglePassword');

        function syncIdentity() {
            mirrors.forEach(function (input) {
                if (input) {
                    input.value = identity.value.trim();
                }
            });
        }

        function syncPassword() {
            if (passUser) {
                passUser.value = password.value;
            }
        }

        function showError(el, msg, input) {
            if (el) {
                el.textContent = msg || '';
            }

            if (!input) return;

            if (msg) {
                input.style.borderColor = 'rgba(248, 113, 113, .78)';
                input.style.boxShadow = '0 0 0 4px rgba(248, 113, 113, .10)';
            } else {
                input.style.borderColor = 'rgba(255,255,255,.10)';
                input.style.boxShadow = 'none';
            }
        }

        identity.addEventListener('input', function () {
            syncIdentity();
            showError(identityError, identity.value.trim() ? '' : 'Ingresa tu usuario o correo.', identity);
        });

        password.addEventListener('input', function () {
            syncPassword();
            showError(passwordError, password.value ? '' : 'Ingresa tu contraseña.', password);
        });

        toggle.addEventListener('click', function () {
            const isPassword = password.type === 'password';
            password.type = isPassword ? 'text' : 'password';
            toggle.textContent = isPassword ? '🙈' : '👁';
        });

        form.addEventListener('submit', function (event) {
            syncIdentity();
            syncPassword();

            let ok = true;

            if (!identity.value.trim()) {
                showError(identityError, 'Ingresa tu usuario o correo.', identity);
                ok = false;
            } else {
                showError(identityError, '', identity);
            }

            if (!password.value) {
                showError(passwordError, 'Ingresa tu contraseña.', password);
                ok = false;
            } else {
                showError(passwordError, '', password);
            }

            if (!ok) {
                event.preventDefault();
            }
        });

        syncIdentity();
        syncPassword();
    })();

    /*
     * Brasas profesionales y no repetitivas.
     * Canvas genera partículas aleatorias: no usa mosaico de CSS, por eso no repite patrón.
     */
    (function () {
        const canvas = document.getElementById('embersCanvas');

        if (!canvas) {
            return;
        }

        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

        if (reducedMotion.matches) {
            return;
        }

        const ctx = canvas.getContext('2d', { alpha: true });
        let width = 0;
        let height = 0;
        let dpr = Math.min(window.devicePixelRatio || 1, 2);
        let particles = [];
        let lastTime = performance.now();
        let spawnAccumulator = 0;

        const colors = [
            { r: 255, g: 214, b: 120 },
            { r: 251, g: 191, b: 36 },
            { r: 249, g: 115, b: 22 },
            { r: 220, g: 38, b: 38 }
        ];

        function random(min, max) {
            return Math.random() * (max - min) + min;
        }

        function resize() {
            const rect = canvas.getBoundingClientRect();
            width = Math.max(1, rect.width);
            height = Math.max(1, rect.height);
            dpr = Math.min(window.devicePixelRatio || 1, 2);

            canvas.width = Math.floor(width * dpr);
            canvas.height = Math.floor(height * dpr);

            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        }

        function createParticle(initial) {
            const baseY = initial ? random(height * 0.25, height * 1.05) : random(height * 0.88, height * 1.08);
            const color = colors[Math.floor(random(0, colors.length))];

            return {
                x: random(-40, width + 40),
                y: baseY,
                size: random(0.8, 2.8),
                glow: random(5, 15),
                vx: random(-8, 8),
                vy: random(-18, -42),
                drift: random(-18, 18),
                wobble: random(0.8, 2.4),
                wobbleSpeed: random(0.7, 1.8),
                life: random(3.5, 8.5),
                age: initial ? random(0, 5.5) : 0,
                alpha: random(0.18, 0.52),
                color
            };
        }

        function seedParticles() {
            const count = Math.floor(Math.min(90, Math.max(38, width / 24)));
            particles = [];

            for (let i = 0; i < count; i++) {
                particles.push(createParticle(true));
            }
        }

        function drawParticle(p, time) {
            const progress = p.age / p.life;
            const fadeIn = Math.min(1, p.age * 1.6);
            const fadeOut = Math.max(0, 1 - progress);
            const alpha = p.alpha * fadeIn * fadeOut;

            if (alpha <= 0) {
                return;
            }

            const wobbleX = Math.sin((time * p.wobbleSpeed) + p.drift) * p.wobble;
            const x = p.x + wobbleX;
            const y = p.y;

            const gradient = ctx.createRadialGradient(x, y, 0, x, y, p.glow);
            gradient.addColorStop(0, `rgba(${p.color.r}, ${p.color.g}, ${p.color.b}, ${alpha})`);
            gradient.addColorStop(0.34, `rgba(${p.color.r}, ${p.color.g}, ${p.color.b}, ${alpha * 0.32})`);
            gradient.addColorStop(1, `rgba(${p.color.r}, ${p.color.g}, ${p.color.b}, 0)`);

            ctx.fillStyle = gradient;
            ctx.beginPath();
            ctx.arc(x, y, p.glow, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = `rgba(255, 238, 180, ${Math.min(0.7, alpha * 1.25)})`;
            ctx.beginPath();
            ctx.arc(x, y, p.size, 0, Math.PI * 2);
            ctx.fill();
        }

        function update(dt) {
            /*
             * Taxa baixa e irregular: menos intensa e mais profissional.
             */
            spawnAccumulator += dt * random(7, 13);

            while (spawnAccumulator >= 1) {
                spawnAccumulator -= 1;

                if (particles.length < 95) {
                    particles.push(createParticle(false));
                }
            }

            for (let i = particles.length - 1; i >= 0; i--) {
                const p = particles[i];

                p.age += dt;
                p.x += (p.vx + Math.sin(p.age * p.wobbleSpeed) * p.drift * 0.08) * dt;
                p.y += p.vy * dt;
                p.vy -= 2.2 * dt;
                p.vx += Math.sin(p.age * 1.7 + p.drift) * 0.8 * dt;

                if (p.age >= p.life || p.y < -50 || p.x < -90 || p.x > width + 90) {
                    particles.splice(i, 1);
                }
            }
        }

        function render(now) {
            const dt = Math.min(0.033, (now - lastTime) / 1000);
            lastTime = now;

            ctx.clearRect(0, 0, width, height);

            /*
             * Glow bajo, suave, sin exagerar.
             */
            const baseGlow = ctx.createLinearGradient(0, height * 0.55, 0, height);
            baseGlow.addColorStop(0, 'rgba(249, 115, 22, 0)');
            baseGlow.addColorStop(0.72, 'rgba(153, 27, 27, 0.10)');
            baseGlow.addColorStop(1, 'rgba(249, 115, 22, 0.18)');
            ctx.fillStyle = baseGlow;
            ctx.fillRect(0, 0, width, height);

            update(dt);

            const t = now / 1000;
            for (const particle of particles) {
                drawParticle(particle, t);
            }

            requestAnimationFrame(render);
        }

        resize();
        seedParticles();
        requestAnimationFrame(function (now) {
            lastTime = now;
            render(now);
        });

        let resizeTimer = null;

        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                resize();
                seedParticles();
            }, 150);
        });
    })();
</script>
</body>
</html>
