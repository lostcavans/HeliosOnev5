@php
    $assignment = $assignment ?? null;
    $user = $user ?? ($assignment->user ?? null);
    $item = $item ?? ($assignment->item ?? null);
    $assigner = $assignment->assigner ?? null;
    $generatedAt = $generatedAt ?? now();

    $userName = trim((string)(($user->nom_user ?? '') . ' ' . ($user->apel_user ?? '')));
    $userName = $userName !== '' ? $userName : ('Usuario #' . ($assignment->id_user ?? '-'));

    $assignerName = trim((string)(($assigner->nom_user ?? '') . ' ' . ($assigner->apel_user ?? '')));
    $assignerName = $assignerName !== '' ? $assignerName : (!empty($assignment->id_asignador) ? 'Usuario #' . $assignment->id_asignador : '-');

    $deviceName = $item->nombre ?? ('Dispositivo #' . ($assignment->id_item ?? '-'));
    $dateText = $generatedAt instanceof \Carbon\Carbon ? $generatedAt->format('d/m/Y H:i:s') : (string) $generatedAt;
    $assignedAt = !empty($assignment->fecha_asignacion) ? \Carbon\Carbon::parse($assignment->fecha_asignacion)->format('d/m/Y H:i') : '-';

    $logoToBase64 = function (string $relativePath): ?string {
        $path = public_path($relativePath);

        if (! is_file($path)) {
            return null;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
    };

    $bomberosLogo = $logoToBase64('assets/branding/bomberos-logo.png');
    $gamlpLogo = $logoToBase64('assets/branding/gamlp-logo.png');
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Comprobante de asignación #{{ $assignment->id_asignacion ?? '' }}</title>
    <style>
        @page { margin: 24px 28px; }

        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            color: #111827;
            margin: 0;
        }

        .letterhead {
            border-bottom: 3px solid #991b1b;
            padding-bottom: 10px;
            margin-bottom: 18px;
        }

        .letterhead table {
            width: 100%;
            border-collapse: collapse;
        }

        .logo {
            width: 76px;
            vertical-align: middle;
        }

        .logo.right {
            text-align: right;
        }

        .logo img {
            max-width: 68px;
            max-height: 68px;
        }

        .center {
            text-align: center;
            vertical-align: middle;
        }

        .institution {
            font-size: 13px;
            font-weight: 800;
            color: #991b1b;
            text-transform: uppercase;
        }

        .system {
            font-size: 11px;
            color: #374151;
            font-weight: 700;
            margin-top: 2px;
        }

        .title {
            font-size: 20px;
            font-weight: 900;
            margin-top: 8px;
        }

        .subtitle {
            color: #6b7280;
            font-size: 10px;
            margin-top: 2px;
        }

        .section-title {
            background: #991b1b;
            color: #fff;
            padding: 7px 9px;
            font-size: 12px;
            font-weight: 900;
            text-transform: uppercase;
            margin: 16px 0 8px;
        }

        table.info {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        table.info td {
            border: 1px solid #d1d5db;
            padding: 7px 8px;
            vertical-align: top;
        }

        .label {
            width: 155px;
            background: #f3f4f6;
            font-weight: 800;
            color: #374151;
        }

        .box {
            min-height: 58px;
            border: 1px solid #d1d5db;
            padding: 9px;
            white-space: pre-line;
            line-height: 1.45;
        }

        .signatures {
            width: 100%;
            border-collapse: collapse;
            margin-top: 44px;
        }

        .signatures td {
            width: 50%;
            text-align: center;
            padding: 34px 20px 0;
        }

        .line {
            border-top: 1px solid #111827;
            padding-top: 6px;
            font-size: 10px;
            color: #374151;
        }

        .footer {
            border-top: 1px solid #d1d5db;
            margin-top: 20px;
            padding-top: 8px;
            text-align: center;
            color: #6b7280;
            font-size: 9px;
        }
    </style>
</head>
<body>
    <div class="letterhead">
        <table>
            <tr>
                <td class="logo">
                    @if($bomberosLogo)
                        <img src="{{ $bomberosLogo }}" alt="Bomberos">
                    @endif
                </td>

                <td class="center">
                    <div class="institution">Bomberos y Rescate</div>
                    <div class="system">Gobierno Autónomo Municipal de La Paz — GAMLPZ</div>
                    <div class="title">Comprobante de asignación de dispositivo</div>
                    <div class="subtitle">Gestor de dispositivos · Helios One v5</div>
                </td>

                <td class="logo right">
                    @if($gamlpLogo)
                        <img src="{{ $gamlpLogo }}" alt="GAMLPZ">
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <table class="info">
        <tr>
            <td class="label">Nº de asignación</td>
            <td>#{{ $assignment->id_asignacion ?? '-' }}</td>
            <td class="label">Fecha de emisión</td>
            <td>{{ $dateText }}</td>
        </tr>
        <tr>
            <td class="label">Estado</td>
            <td>{{ ucfirst((string)($assignment->estado ?? '-')) }}</td>
            <td class="label">Fecha de asignación</td>
            <td>{{ $assignedAt }}</td>
        </tr>
    </table>

    <div class="section-title">Usuario designado</div>
    <table class="info">
        <tr>
            <td class="label">Usuario</td>
            <td>{{ $userName }}</td>
            <td class="label">ID_USER</td>
            <td>{{ $assignment->id_user ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Cargo</td>
            <td>{{ $user->cargo->nom_cargo ?? '-' }}</td>
            <td class="label">Asignado por</td>
            <td>{{ $assignerName }}</td>
        </tr>
    </table>

    <div class="section-title">Dispositivo asignado</div>
    <table class="info">
        <tr>
            <td class="label">Dispositivo</td>
            <td>{{ $deviceName }}</td>
            <td class="label">ID_ITEM</td>
            <td>{{ $assignment->id_item ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Categoría</td>
            <td>{{ $item->categoria ?? '-' }}</td>
            <td class="label">Ubicación</td>
            <td>{{ $item->ubicacion ?? '-' }}</td>
        </tr>
    </table>

    <div class="section-title">Archivo Arduino</div>
    <table class="info">
        <tr>
            <td class="label">Archivo .INO</td>
            <td colspan="3">{{ $inoPath ?: 'No informado' }}</td>
        </tr>
    </table>

    <div class="section-title">Observaciones</div>
    <div class="box">{{ $assignment->observaciones ?? 'Sin observaciones registradas.' }}</div>

    <table class="signatures">
        <tr>
            <td>
                <div class="line">Firma del usuario receptor</div>
            </td>
            <td>
                <div class="line">Firma del responsable de asignación</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Documento generado por Helios One v5 · Todos los derechos reservados a GAMLPZ - La Paz, Bolivia.
    </div>

    @if(!class_exists(\Dompdf\Dompdf::class))
        <script>
            window.addEventListener('load', function () {
                window.print();
            });
        </script>
    @endif
</body>
</html>
