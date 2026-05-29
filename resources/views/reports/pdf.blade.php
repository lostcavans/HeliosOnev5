@php
    $generatedAt = $generatedAt ?? now();
    $rows = collect($rows ?? []);
    $columns = collect($columns ?? []);
    $filters = $filters ?? [];
    $summary = $summary ?? [];
    $reportTitle = $reportTitle ?? 'Reporte';
    $reportSubtitle = $reportSubtitle ?? 'Exportación de datos';

    $generatedByName = 'Usuario del sistema';

    if (isset($generatedBy) && is_object($generatedBy)) {
        $generatedByName = trim((string)(($generatedBy->nom_user ?? '') . ' ' . ($generatedBy->apel_user ?? '')));
        $generatedByName = $generatedByName !== '' ? $generatedByName : ($generatedBy->email_user ?? 'Usuario del sistema');
    }

    $logoToBase64 = function (string $relativePath): ?string {
        $path = public_path($relativePath);

        if (!is_file($path)) {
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
    <title>{{ $reportTitle }}</title>
    <style>
        @page { margin: 22px 24px 28px 24px; }
        body {
            margin: 0;
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9px;
            color: #111827;
            background: #fff;
        }

        .letterhead {
            border-bottom: 3px solid #991b1b;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .letterhead-table {
            width: 100%;
            border-collapse: collapse;
        }

        .logo-cell {
            width: 74px;
            vertical-align: middle;
            text-align: center;
        }

        .logo-cell img {
            max-width: 64px;
            max-height: 64px;
        }

        .title-cell {
            text-align: center;
            vertical-align: middle;
        }

        .institution {
            font-size: 13px;
            color: #991b1b;
            font-weight: 900;
            text-transform: uppercase;
        }

        .system {
            font-size: 11px;
            font-weight: 700;
            color: #374151;
            margin-top: 2px;
        }

        .report-title {
            font-size: 18px;
            font-weight: 900;
            margin-top: 8px;
        }

        .report-subtitle {
            color: #6b7280;
            margin-top: 2px;
        }

        .meta,
        .summary {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .meta td,
        .summary td {
            border: 1px solid #e5e7eb;
            padding: 6px;
            vertical-align: top;
        }

        .meta-label,
        .summary-label {
            background: #f3f4f6;
            font-weight: 800;
            width: 130px;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }

        table.data th {
            background: #991b1b;
            color: #fff;
            font-weight: 900;
            padding: 5px;
            border: 1px solid #7f1d1d;
        }

        table.data td {
            padding: 4px;
            border: 1px solid #e5e7eb;
            word-break: break-word;
        }

        table.data tr:nth-child(even) td {
            background: #f9fafb;
        }

        .footer {
            margin-top: 12px;
            color: #6b7280;
            font-size: 8px;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="letterhead">
        <table class="letterhead-table">
            <tr>
                <td class="logo-cell">
                    @if($bomberosLogo)
                        <img src="{{ $bomberosLogo }}">
                    @endif
                </td>

                <td class="title-cell">
                    <div class="institution">Gobierno Autónomo Municipal de La Paz</div>
                    <div class="system">Helios One v5 — Sistema de monitoreo y control operativo</div>
                    <div class="report-title">{{ $reportTitle }}</div>
                    <div class="report-subtitle">{{ $reportSubtitle }}</div>
                </td>

                <td class="logo-cell">
                    @if($gamlpLogo)
                        <img src="{{ $gamlpLogo }}">
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <table class="meta">
        <tr>
            <td class="meta-label">Generado por</td>
            <td>{{ $generatedByName }}</td>
            <td class="meta-label">Fecha</td>
            <td>{{ $generatedAt instanceof \Carbon\Carbon ? $generatedAt->format('d/m/Y H:i:s') : $generatedAt }}</td>
        </tr>
        <tr>
            <td class="meta-label">Registros</td>
            <td>{{ $rows->count() }}</td>
            <td class="meta-label">Filtros</td>
            <td>
                @forelse($filters as $key => $value)
                    @if($value !== null && $value !== '')
                        <strong>{{ $key }}:</strong> {{ is_array($value) ? json_encode($value) : $value }}&nbsp;
                    @endif
                @empty
                    Sin filtros
                @endforelse
            </td>
        </tr>
    </table>

    @if(!empty($summary))
        <table class="summary">
            @foreach(array_chunk($summary, 2, true) as $chunk)
                <tr>
                    @foreach($chunk as $key => $value)
                        <td class="summary-label">{{ \Illuminate\Support\Str::headline((string)$key) }}</td>
                        <td>{{ $value === null ? '-' : $value }}</td>
                    @endforeach

                    @if(count($chunk) === 1)
                        <td></td><td></td>
                    @endif
                </tr>
            @endforeach
        </table>
    @endif

    <table class="data">
        <thead>
            <tr>
                @foreach($columns as $label)
                    <th>{{ $label }}</th>
                @endforeach
            </tr>
        </thead>

        <tbody>
            @forelse($rows as $row)
                @php $array = (array)$row; @endphp
                <tr>
                    @foreach($columns->keys() as $key)
                        <td>
                            @php
                                $value = $array[$key] ?? '';
                                if (is_array($value) || is_object($value)) {
                                    $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                                }
                            @endphp
                            {{ $value === null || $value === '' ? '-' : $value }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ max(1, $columns->count()) }}">Sin datos.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Helios One v5 — Reporte generado automáticamente.
    </div>
</body>
</html>
