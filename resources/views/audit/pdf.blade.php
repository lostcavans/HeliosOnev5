@php
    use Illuminate\Support\Str;

    $generatedAt = $generatedAt ?? now();

    /*
     * Compatibilidade:
     * Algumas versões do controller enviavam $rows.
     * Outras views esperavam $logs.
     * Aqui aceitamos os dois para nunca gerar PDF vazio indevidamente.
     */
    $logs = collect($logs ?? $rows ?? $records ?? []);
    $filters = collect($filters ?? []);
    $columns = collect($columns ?? []);

    if ($columns->isEmpty() && $logs->isNotEmpty()) {
        $first = $logs->first();
        $columns = collect(is_array($first) ? array_keys($first) : array_keys((array) $first));
    }

    /*
     * Compatibilidade:
     * $generatedBy pode vir como objeto do usuário ou como texto.
     */
    if (! empty($generatedByName)) {
        $userName = (string) $generatedByName;
    } elseif (isset($generatedBy) && is_string($generatedBy) && trim($generatedBy) !== '') {
        $userName = trim($generatedBy);
    } elseif (isset($generatedBy) && is_object($generatedBy)) {
        $userName = trim((string) (($generatedBy->nom_user ?? '') . ' ' . ($generatedBy->apel_user ?? '')));

        if ($userName === '') {
            foreach (['name', 'nombre', 'email_user', 'email', 'usuario'] as $field) {
                if (! empty($generatedBy->{$field})) {
                    $userName = (string) $generatedBy->{$field};
                    break;
                }
            }
        }

        $userName = $userName !== '' ? $userName : 'Usuario del sistema';
    } else {
        $authUser = auth()->user();

        if ($authUser) {
            $userName = trim((string) (($authUser->nom_user ?? '') . ' ' . ($authUser->apel_user ?? '')));

            if ($userName === '') {
                $userName = $authUser->name
                    ?? $authUser->nombre
                    ?? $authUser->email_user
                    ?? $authUser->email
                    ?? 'Usuario del sistema';
            }
        } else {
            $userName = 'Usuario del sistema';
        }
    }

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

    $bomberosLogo = $bomberosLogo ?? $logoToBase64('assets/branding/bomberos-logo.png');
    $gamlpLogo = $gamlpLogo ?? $logoToBase64('assets/branding/gamlp-logo.png');

    $valueFor = function ($row, string $key) {
        if (is_array($row)) {
            return $row[$key] ?? '';
        }

        if (is_object($row)) {
            return $row->{$key} ?? '';
        }

        return '';
    };

    $dateText = $generatedAt instanceof \Carbon\Carbon
        ? $generatedAt->format('d/m/Y H:i:s')
        : (string) $generatedAt;
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Bitácora del Sistema</title>
    <style>
        @page {
            margin: 22px 24px 28px 24px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10.5px;
            color: #111827;
            background: #ffffff;
        }

        .letterhead {
            width: 100%;
            border-bottom: 3px solid #991b1b;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .letterhead-table {
            width: 100%;
            border-collapse: collapse;
        }

        .letterhead-logo {
            width: 72px;
            text-align: left;
            vertical-align: middle;
        }

        .letterhead-logo.right {
            text-align: right;
        }

        .letterhead-logo img {
            max-width: 64px;
            max-height: 64px;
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

        .report-title {
            margin-top: 8px;
            font-size: 18px;
            font-weight: 900;
            color: #111827;
        }

        .report-subtitle {
            margin-top: 2px;
            font-size: 11px;
            color: #6b7280;
        }

        .meta {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 14px 0;
        }

        .meta td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            vertical-align: top;
        }

        .meta-label {
            width: 130px;
            font-weight: 800;
            color: #374151;
            background: #f3f4f6;
        }

        .filters {
            margin: 0 0 14px 0;
            padding: 8px 10px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            line-height: 1.45;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.data th,
        table.data td {
            border: 1px solid #d1d5db;
            padding: 5px 6px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        table.data th {
            background: #991b1b;
            color: #ffffff;
            font-weight: 800;
            font-size: 9.5px;
            text-transform: uppercase;
        }

        table.data tr:nth-child(even) td {
            background: #f9fafb;
        }

        .empty {
            padding: 18px;
            text-align: center;
            border: 1px solid #d1d5db;
            color: #6b7280;
            background: #f9fafb;
        }

        .footer {
            margin-top: 14px;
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
                    @if($bomberosLogo)
                        <img src="{{ $bomberosLogo }}" alt="Bomberos">
                    @endif
                </td>

                <td class="letterhead-center">
                    <div class="institution">Bomberos y Rescate</div>
                    <div class="system">Gobierno Autónomo Municipal de La Paz — GAMLPZ</div>
                    <div class="report-title">Bitácora del Sistema</div>
                    <div class="report-subtitle">Registro de acciones y auditoría · Helios One v5</div>
                </td>

                <td class="letterhead-logo right">
                    @if($gamlpLogo)
                        <img src="{{ $gamlpLogo }}" alt="GAMLPZ">
                    @endif
                </td>
            </tr>
        </table>
    </header>

    <table class="meta">
        <tr>
            <td class="meta-label">Generado por</td>
            <td>{{ $userName }}</td>
            <td class="meta-label">Fecha y hora</td>
            <td>{{ $dateText }}</td>
        </tr>
        <tr>
            <td class="meta-label">Sistema</td>
            <td>Helios One v5</td>
            <td class="meta-label">Registros</td>
            <td>{{ number_format($logs->count(), 0, ',', '.') }}</td>
        </tr>
    </table>

    @if($filters->filter(fn($value) => filled($value))->isNotEmpty())
        <div class="filters">
            <strong>Filtros aplicados:</strong>
            @foreach($filters as $key => $value)
                @if(filled($value))
                    {{ Str::headline((string) $key) }}: {{ is_array($value) ? implode(', ', $value) : $value }}@if(!$loop->last);@endif
                @endif
            @endforeach
        </div>
    @endif

    @if($logs->isEmpty())
        <div class="empty">No hay registros de bitácora para exportar con los filtros seleccionados.</div>
    @else
        <table class="data">
            <thead>
                <tr>
                    @foreach($columns as $column)
                        <th>{{ Str::headline((string) $column) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($logs as $row)
                    <tr>
                        @foreach($columns as $column)
                            @php
                                $value = $valueFor($row, (string) $column);

                                if ($value instanceof \Carbon\Carbon) {
                                    $value = $value->format('d/m/Y H:i:s');
                                }

                                if (is_array($value) || is_object($value)) {
                                    $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                                }
                            @endphp
                            <td>{{ Str::limit((string) ($value ?? ''), 180) }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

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
