@php
    use Illuminate\Support\Str;

    $record = $record ?? $maintenance ?? null;
    $generatedAt = $generatedAt ?? now();

    $userName = 'Usuario del sistema';

    if (!empty($generatedBy)) {
        $userName = trim((string) (($generatedBy->nom_user ?? '') . ' ' . ($generatedBy->apel_user ?? '')));

        if ($userName === '') {
            $userName = $generatedBy->name
                ?? $generatedBy->nombre
                ?? $generatedBy->email_user
                ?? $generatedBy->email
                ?? 'Usuario del sistema';
        }
    }

    $tecnico = trim((string) (($record->nom_user ?? '') . ' ' . ($record->apel_user ?? '')));

    if ($tecnico === '') {
        $tecnico = $record->email_user ?? 'No informado';
    }

    $estado = (string) ($record->estado ?? '-');
    $repuestos = collect();

    if (!empty($record->repuestos_utilizados)) {
        $decoded = json_decode((string) $record->repuestos_utilizados, true);

        if (is_array($decoded)) {
            $repuestos = collect($decoded);
        }
    }

    $fechaProgramada = !empty($record->fecha_programada)
        ? \Carbon\Carbon::parse($record->fecha_programada)->format('d/m/Y')
        : '-';

    $fechaRealizacion = !empty($record->fecha_realizacion)
        ? \Carbon\Carbon::parse($record->fecha_realizacion)->format('d/m/Y')
        : '-';

    $fechaGeneracion = $generatedAt instanceof \Carbon\Carbon
        ? $generatedAt->format('d/m/Y H:i:s')
        : (string) $generatedAt;

    $money = function ($value) {
        if ($value === null || $value === '') {
            return '-';
        }

        return number_format((float) $value, 2, ',', '.');
    };
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Hoja de mantenimiento #{{ $record->id_mantenimiento ?? '' }}</title>
    <style>
        @page {
            margin: 22px 26px 28px 26px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: DejaVu Sans, Arial, sans-serif;
            color: #111827;
            font-size: 11px;
            background: #ffffff;
        }

        .letterhead {
            width: 100%;
            border-bottom: 3px solid #991b1b;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }

        .letterhead-table {
            width: 100%;
            border-collapse: collapse;
        }

        .letterhead-logo {
            width: 78px;
            vertical-align: middle;
        }

        .letterhead-logo.right {
            text-align: right;
        }

        .letterhead-logo img {
            max-width: 68px;
            max-height: 68px;
            object-fit: contain;
        }

        .letterhead-center {
            text-align: center;
            vertical-align: middle;
        }

        .institution {
            font-size: 13px;
            font-weight: 800;
            color: #991b1b;
            text-transform: uppercase;
            letter-spacing: .03em;
        }

        .system {
            margin-top: 2px;
            font-size: 11px;
            font-weight: 700;
            color: #374151;
        }

        .title {
            margin-top: 8px;
            font-size: 20px;
            font-weight: 900;
            color: #111827;
        }

        .subtitle {
            margin-top: 2px;
            font-size: 10px;
            color: #6b7280;
        }

        .meta-table,
        .info-table,
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .meta-table td,
        .info-table td,
        .data-table th,
        .data-table td {
            border: 1px solid #d1d5db;
            padding: 7px 8px;
            vertical-align: top;
        }

        .label {
            width: 150px;
            font-weight: 800;
            color: #374151;
            background: #f3f4f6;
        }

        .section-title {
            margin: 15px 0 8px;
            padding: 7px 9px;
            color: #ffffff;
            background: #991b1b;
            font-size: 12px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: .03em;
            border-radius: 4px;
        }

        .badge {
            display: inline-block;
            padding: 3px 7px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 800;
            border: 1px solid #d1d5db;
            background: #f3f4f6;
        }

        .badge.ok {
            color: #166534;
            background: #dcfce7;
            border-color: #bbf7d0;
        }

        .badge.warn {
            color: #92400e;
            background: #fef3c7;
            border-color: #fde68a;
        }

        .badge.danger {
            color: #991b1b;
            background: #fee2e2;
            border-color: #fecaca;
        }

        .data-table th {
            background: #374151;
            color: #ffffff;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
        }

        .data-table tr:nth-child(even) td {
            background: #f9fafb;
        }

        .text-box {
            min-height: 62px;
            border: 1px solid #d1d5db;
            padding: 9px;
            line-height: 1.45;
            white-space: pre-line;
            margin-bottom: 12px;
        }

        .signatures {
            width: 100%;
            border-collapse: collapse;
            margin-top: 36px;
        }

        .signatures td {
            width: 50%;
            text-align: center;
            padding: 34px 20px 0;
            vertical-align: bottom;
        }

        .signature-line {
            border-top: 1px solid #111827;
            padding-top: 6px;
            font-size: 10px;
            color: #374151;
        }

        .footer {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #d1d5db;
            font-size: 9px;
            color: #6b7280;
            text-align: center;
        }
    </style>
</head>
<body>
    <header class="letterhead">
        <table class="letterhead-table">
            <tr>
                <td class="letterhead-logo">
                    @if(!empty($bomberosLogo))
                        <img src="{{ $bomberosLogo }}" alt="Bomberos">
                    @endif
                </td>

                <td class="letterhead-center">
                    <div class="institution">Bomberos y Rescate</div>
                    <div class="system">Gobierno Autónomo Municipal de La Paz — GAMLPZ</div>
                    <div class="title">Hoja de mantenimiento</div>
                    <div class="subtitle">Control técnico de equipos especializados · Helios One v5</div>
                </td>

                <td class="letterhead-logo right">
                    @if(!empty($gamlpLogo))
                        <img src="{{ $gamlpLogo }}" alt="GAMLPZ">
                    @endif
                </td>
            </tr>
        </table>
    </header>

    <table class="meta-table">
        <tr>
            <td class="label">Nº de mantenimiento</td>
            <td>#{{ $record->id_mantenimiento ?? '-' }}</td>
            <td class="label">Generado por</td>
            <td>{{ $userName }}</td>
        </tr>
        <tr>
            <td class="label">Fecha y hora de emisión</td>
            <td>{{ $fechaGeneracion }}</td>
            <td class="label">Estado</td>
            <td>
                <span class="badge {{ $estado === 'completado' ? 'ok' : ($estado === 'pendiente' ? 'warn' : 'danger') }}">
                    {{ ucfirst(str_replace('_', ' ', $estado)) }}
                </span>
            </td>
        </tr>
    </table>

    <div class="section-title">Datos del equipo</div>

    <table class="info-table">
        <tr>
            <td class="label">Equipo</td>
            <td>{{ $record->equipo_nombre ?? '-' }}</td>
            <td class="label">Estado del equipo</td>
            <td>{{ $record->estado_equipo ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Categoría</td>
            <td>{{ $record->equipo_categoria ?? '-' }}</td>
            <td class="label">Ubicación</td>
            <td>{{ $record->equipo_ubicacion ?? '-' }}</td>
        </tr>
    </table>

    <div class="section-title">Datos del mantenimiento</div>

    <table class="info-table">
        <tr>
            <td class="label">Tipo</td>
            <td>{{ ucfirst((string) ($record->tipo_mantenimiento ?? '-')) }}</td>
            <td class="label">Técnico responsable</td>
            <td>{{ $tecnico }}</td>
        </tr>
        <tr>
            <td class="label">Fecha programada</td>
            <td>{{ $fechaProgramada }}</td>
            <td class="label">Fecha de realización</td>
            <td>{{ $fechaRealizacion }}</td>
        </tr>
        <tr>
            <td class="label">Costo</td>
            <td colspan="3">Bs. {{ $money($record->costo ?? null) }}</td>
        </tr>
    </table>

    <div class="section-title">Descripción del servicio</div>
    <div class="text-box">{{ $record->descripcion ?? 'Sin descripción registrada.' }}</div>

    <div class="section-title">Observaciones</div>
    <div class="text-box">{{ $record->observaciones ?? 'Sin observaciones registradas.' }}</div>

    <div class="section-title">Repuestos utilizados</div>

    @if($repuestos->isEmpty())
        <div class="text-box">No se registraron repuestos utilizados para este mantenimiento.</div>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th>Repuesto</th>
                    <th>Modelo compatible</th>
                    <th>Cantidad</th>
                    <th>Ubicación</th>
                </tr>
            </thead>
            <tbody>
                @foreach($repuestos as $repuesto)
                    <tr>
                        <td>{{ $repuesto['nombre'] ?? 'Repuesto' }}</td>
                        <td>{{ $repuesto['modelo_compatible'] ?? '-' }}</td>
                        <td>{{ $repuesto['cantidad'] ?? 1 }}</td>
                        <td>{{ $repuesto['ubicacion'] ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="signatures">
        <tr>
            <td>
                <div class="signature-line">Firma del técnico responsable</div>
            </td>
            <td>
                <div class="signature-line">Firma de revisión / supervisión</div>
            </td>
        </tr>
    </table>

    <footer class="footer">
        Documento generado por Helios One v5 · Todos los derechos reservados a GAMLPZ - La Paz, Bolivia.
    </footer>

    @if(!class_exists(\Dompdf\Dompdf::class))
        <script>
            window.addEventListener('load', function () {
                window.print();
            });
        </script>
    @endif
</body>
</html>
