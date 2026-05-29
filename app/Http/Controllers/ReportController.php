<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View|StreamedResponse|Response
    {
        $reportType = (string) $request->query('report_type', '');

        if ($reportType === '') {
            return view('reports.index', $this->baseViewData([
                'reportType' => '',
                'title' => 'Reportes',
                'rows' => collect(),
                'columns' => collect(),
                'chartData' => [],
                'summary' => [],
                'period' => $this->periodFromRequest($request),
            ]));
        }

        [$title, $rows, $columns, $summary, $chartData] = $this->buildReport($request, $reportType);

        if ($request->query('format') === 'csv' || $request->boolean('export')) {
            return $this->csvExport($title, $rows, $columns);
        }

        if ($request->query('format') === 'pdf') {
            return $this->pdfExport($title, $rows, $columns, $request, $summary);
        }

        return view('reports.index', $this->baseViewData([
            'reportType' => $reportType,
            'title' => $title,
            'rows' => $rows,
            'columns' => $columns,
            'chartData' => $chartData,
            'summary' => $summary,
            'period' => $this->periodFromRequest($request),
        ]));
    }

    public function health(Request $request): View|StreamedResponse|Response
    {
        $request->merge(['report_type' => 'health_bpm_spo2']);

        return $this->index($request);
    }

    public function missions(Request $request): View|StreamedResponse|Response
    {
        $request->merge(['report_type' => 'missions']);

        return $this->index($request);
    }

    public function inventory(Request $request): View|StreamedResponse|Response
    {
        $reportType = (string) $request->query('report_type', 'inventory_status');

        if (! in_array($reportType, ['inventory_status', 'inventory_movements'], true)) {
            $reportType = 'inventory_status';
        }

        $request->merge(['report_type' => $reportType]);

        return $this->index($request);
    }

    private function baseViewData(array $extra = []): array
    {
        return array_merge([
            'users' => $this->usersList(),
            'reportTypes' => $this->reportTypes(),
            'periodTypes' => $this->periodTypes(),
        ], $extra);
    }

    private function reportTypes(): array
    {
        return [
            'health_bpm_spo2' => 'BPM / SpO2 por usuario',
            'missions' => 'Misiones',
            'users' => 'Usuarios',
            'inventory_status' => 'Estado de inventario',
            'inventory_movements' => 'Movimiento de inventario',
        ];
    }

    private function periodTypes(): array
    {
        return [
            'day' => 'Día',
            'week' => 'Semana',
            'month' => 'Mes',
            'semester' => 'Semestre',
            'year' => 'Año',
        ];
    }

    private function buildReport(Request $request, string $reportType): array
    {
        return match ($reportType) {
            'health_bpm_spo2' => $this->healthBpmSpo2Report($request),
            'missions' => $this->missionsReport($request),
            'users' => $this->usersReport($request),
            'inventory_status' => $this->inventoryStatusReport($request),
            'inventory_movements' => $this->inventoryMovementsReport($request),
            default => ['Reporte no disponible', collect(), collect(), [], []],
        };
    }

    private function periodFromRequest(Request $request): array
    {
        $periodType = (string) $request->query('period_type', 'month');

        if (! in_array($periodType, ['day', 'week', 'month', 'semester', 'year'], true)) {
            $periodType = 'month';
        }

        $date = $request->query('date')
            ? Carbon::parse((string) $request->query('date'))
            : now();

        $year = (int) $request->query('year', $date->year);
        $month = (int) $request->query('month', $date->month);
        $semester = (int) $request->query('semester', $month <= 6 ? 1 : 2);

        if ($semester !== 2) {
            $semester = 1;
        }

        $date = Carbon::create($year, max(1, min(12, $month)), max(1, min(28, $date->day)));

        [$from, $to] = match ($periodType) {
            'day' => [$date->copy()->startOfDay(), $date->copy()->endOfDay()],
            'week' => [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()],
            'semester' => [
                Carbon::create($year, $semester === 1 ? 1 : 7, 1)->startOfDay(),
                Carbon::create($year, $semester === 1 ? 6 : 12, 1)->endOfMonth()->endOfDay(),
            ],
            'year' => [Carbon::create($year, 1, 1)->startOfDay(), Carbon::create($year, 12, 31)->endOfDay()],
            default => [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()],
        };

        return [
            'type' => $periodType,
            'from' => $from,
            'to' => $to,
            'year' => $year,
            'month' => $month,
            'semester' => $semester,
            'date' => $date->toDateString(),
            'label' => $this->periodLabel($periodType, $from, $to, $semester),
        ];
    }

    private function periodLabel(string $periodType, Carbon $from, Carbon $to, int $semester): string
    {
        return match ($periodType) {
            'day' => $from->format('d/m/Y'),
            'week' => $from->format('d/m/Y') . ' a ' . $to->format('d/m/Y'),
            'semester' => $semester . 'º semestre de ' . $from->format('Y'),
            'year' => $from->format('Y'),
            default => $from->format('m/Y'),
        };
    }

    private function healthBpmSpo2Report(Request $request): array
    {
        $period = $this->periodFromRequest($request);
        $userId = (int) $request->query('user_id', 0);

        $columns = collect([
            'id_user' => 'ID usuario',
            'usuario' => 'Usuario',
            'bpm' => 'BPM',
            'spo2' => 'SpO2',
            'timestamp' => 'Fecha/Hora',
        ]);

        if (! Schema::hasTable('bpm_data')) {
            return ['Reporte BPM / SpO2 por usuario', collect(), $columns, ['error' => 'Tabla bpm_data no encontrada.'], []];
        }

        $query = DB::table('bpm_data as b')
            ->leftJoin('user as u', 'u.id_user', '=', 'b.id_user')
            ->whereBetween('b.timestamp', [$period['from'], $period['to']])
            ->select([
                'b.id_user',
                DB::raw("TRIM(CONCAT(COALESCE(u.nom_user, ''), ' ', COALESCE(u.apel_user, ''))) as usuario"),
                'b.bpm',
                DB::raw('b.SPo2 as spo2'),
                'b.timestamp',
            ])
            ->orderBy('b.timestamp');

        if ($userId > 0) {
            $query->where('b.id_user', $userId);
        }

        $rows = $query->get()->map(function ($row) {
            $row->usuario = $row->usuario ?: ('Usuario #' . $row->id_user);
            return $row;
        });

        $summary = [
            'periodo' => $period['label'],
            'total_registros' => $rows->count(),
            'promedio_bpm' => $rows->avg('bpm') ? round((float) $rows->avg('bpm'), 2) : null,
            'promedio_spo2' => $rows->avg('spo2') ? round((float) $rows->avg('spo2'), 2) : null,
            'min_bpm' => $rows->min('bpm'),
            'max_bpm' => $rows->max('bpm'),
            'min_spo2' => $rows->min('spo2'),
            'max_spo2' => $rows->max('spo2'),
        ];

        $chartData = $rows->take(500)->map(fn ($row) => [
            'label' => Carbon::parse($row->timestamp)->format($period['type'] === 'day' ? 'H:i' : 'd/m H:i'),
            'bpm' => is_numeric($row->bpm) ? (float) $row->bpm : null,
            'spo2' => is_numeric($row->spo2) ? (float) $row->spo2 : null,
        ])->values()->all();

        return ['Reporte BPM / SpO2 por usuario', $rows, $columns, $summary, $chartData];
    }

    private function missionsReport(Request $request): array
    {
        $periodType = (string) $request->query('period_type', 'month');
        if (! in_array($periodType, ['month', 'semester', 'year'], true)) {
            $request->merge(['period_type' => 'month']);
        }

        $period = $this->periodFromRequest($request);

        $columns = collect([
            'id_mis' => 'ID',
            'cod_mis' => 'Código',
            'nom_mis' => 'Misión',
            'tipo_mis' => 'Tipo',
            'nivel_mis' => 'Nivel',
            'grupo' => 'Grupo',
            'fec_mis' => 'Inicio',
            'fin_mis' => 'Fin',
            'estado' => 'Estado',
            'ubicacion_lat' => 'Latitud',
            'ubicacion_lng' => 'Longitud',
        ]);

        if (! Schema::hasTable('mision')) {
            return ['Reporte de misiones', collect(), $columns, ['error' => 'Tabla mision no encontrada.'], []];
        }

        $rows = DB::table('mision as m')
            ->leftJoin('grupo as g', 'g.id_grupo', '=', 'm.id_grupo')
            ->whereBetween('m.fec_mis', [$period['from'], $period['to']])
            ->select([
                'm.id_mis',
                'm.cod_mis',
                'm.nom_mis',
                'm.tipo_mis',
                'm.nivel_mis',
                'g.nom_grup as grupo',
                'm.fec_mis',
                'm.fin_mis',
                DB::raw("CASE WHEN m.stat_mis = 1 THEN 'Activa' ELSE 'Concluida' END as estado"),
                'm.ubicacion_lat',
                'm.ubicacion_lng',
            ])
            ->orderByDesc('m.fec_mis')
            ->get();

        $summary = [
            'periodo' => $period['label'],
            'total_misiones' => $rows->count(),
            'activas' => $rows->where('estado', 'Activa')->count(),
            'concluidas' => $rows->where('estado', 'Concluida')->count(),
        ];

        return ['Reporte de misiones', $rows, $columns, $summary, []];
    }

    private function usersReport(Request $request): array
    {
        $columns = collect([
            'id_user' => 'ID',
            'nombre' => 'Nombre',
            'ci' => 'CI',
            'email' => 'Correo',
            'celular' => 'Celular',
            'cargo' => 'Cargo',
            'peso_acceso' => 'Peso acceso',
            'grupo' => 'Grupo',
            'turno' => 'Turno',
            'estado' => 'Estado',
        ]);

        if (! Schema::hasTable('user')) {
            return ['Reporte de usuarios', collect(), $columns, ['error' => 'Tabla user no encontrada.'], []];
        }

        $rows = DB::table('user as u')
            ->leftJoin('cargo as c', 'c.id_cargo', '=', 'u.id_cargo')
            ->leftJoin('user_grup as ug', 'ug.id_user', '=', 'u.id_user')
            ->leftJoin('grupo as g', 'g.id_grupo', '=', 'ug.id_grupo')
            ->select([
                'u.id_user',
                DB::raw("TRIM(CONCAT(COALESCE(u.nom_user, ''), ' ', COALESCE(u.apel_user, ''))) as nombre"),
                DB::raw('u.CI_user as ci'),
                DB::raw('u.email_user as email'),
                DB::raw('u.cel_user as celular'),
                'c.nom_cargo as cargo',
                'c.peso_acceso',
                'g.nom_grup as grupo',
                'u.turno',
                DB::raw("CASE WHEN u.status_user = 1 THEN 'Activo' ELSE 'Inactivo' END as estado"),
            ])
            ->orderBy('u.nom_user')
            ->get();

        $summary = [
            'total_usuarios' => $rows->count(),
            'activos' => $rows->where('estado', 'Activo')->count(),
            'inactivos' => $rows->where('estado', 'Inactivo')->count(),
        ];

        return ['Reporte de usuarios', $rows, $columns, $summary, []];
    }


    private function inventoryStatusReport(Request $request): array
    {
        $columns = collect([
            'id_item' => 'ID',
            'nombre' => 'Producto / Equipo',
            'categoria' => 'Categoría',
            'tipo_inventario' => 'Tipo inventario',
            'estado_equipo' => 'Estado',
            'stock_actual' => 'Stock',
            'unidad_medida' => 'Unidad',
            'ubicacion' => 'Ubicación',
            'responsable' => 'Responsable',
        ]);

        if (! Schema::hasTable('almacen')) {
            return ['Reporte de estado de inventario', collect(), $columns, ['error' => 'Tabla almacen no encontrada.'], []];
        }

        $query = DB::table('almacen as a');

        /*
         * La base real no tiene la tabla tipo_inventario.
         * Por eso NO hacemos join fijo. Si la tabla existe, usamos su nombre;
         * si no existe, mostramos el valor de almacen.id_tipo_inventario.
         */
        if (Schema::hasTable('tipo_inventario')) {
            $query->leftJoin('tipo_inventario as ti', 'ti.id_tipo_inventario', '=', 'a.id_tipo_inventario');
            $tipoSelect = DB::raw('COALESCE(ti.nombre, a.id_tipo_inventario) as tipo_inventario');
        } else {
            $tipoSelect = DB::raw('a.id_tipo_inventario as tipo_inventario');
        }

        /*
         * Responsable también queda protegido por columnas reales.
         */
        $hasResponsibleColumn = Schema::hasColumn('almacen', 'id_responsable') && Schema::hasTable('user');

        if ($hasResponsibleColumn) {
            $query->leftJoin('user as u', 'u.id_user', '=', 'a.id_responsable');
            $responsableSelect = DB::raw("TRIM(CONCAT(COALESCE(u.nom_user, ''), ' ', COALESCE(u.apel_user, ''))) as responsable");
        } else {
            $responsableSelect = DB::raw("'' as responsable");
        }

        $select = [
            'a.id_item',
            'a.nombre',
            DB::raw($this->safeColumnExpression('almacen', 'categoria', 'a', "''") . ' as categoria'),
            $tipoSelect,
            DB::raw($this->safeColumnExpression('almacen', 'estado_equipo', 'a', "'sin_estado'") . ' as estado_equipo'),
            DB::raw($this->safeColumnExpression('almacen', 'stock_actual', 'a', '0') . ' as stock_actual'),
            DB::raw($this->safeColumnExpression('almacen', 'unidad_medida', 'a', "''") . ' as unidad_medida'),
            DB::raw($this->safeColumnExpression('almacen', 'ubicacion', 'a', "''") . ' as ubicacion'),
            $responsableSelect,
        ];

        $rows = $query
            ->select($select)
            ->orderBy('a.nombre')
            ->get();

        $summary = [
            'total_items' => $rows->count(),
            'disponibles' => $rows->where('estado_equipo', 'disponible')->count(),
            'mantenimiento' => $rows->where('estado_equipo', 'mantenimiento')->count(),
            'danados' => $rows->where('estado_equipo', 'danado')->count(),
            'observacion' => $rows->where('estado_equipo', 'en_observacion')->count(),
        ];

        return ['Reporte de estado de inventario', $rows, $columns, $summary, []];
    }



    private function inventoryMovementsReport(Request $request): array
    {
        $period = $this->periodFromRequest($request);
        $userId = (int) $request->query('user_id', 0);

        $columns = collect([
            'id_movimiento' => 'ID',
            'fecha_movimiento' => 'Fecha',
            'usuario' => 'Usuario',
            'item' => 'Producto / Equipo',
            'tipo_movimiento' => 'Movimiento',
            'cantidad' => 'Cantidad',
            'observacion' => 'Observación',
        ]);

        $movementTable = null;

        foreach (['movimientos_almacen', 'inventory_movements', 'almacen_movimientos'] as $candidate) {
            if (Schema::hasTable($candidate)) {
                $movementTable = $candidate;
                break;
            }
        }

        if (! $movementTable) {
            return [
                'Reporte de movimiento de inventario',
                collect(),
                $columns,
                ['error' => 'No se encontró tabla de movimientos de inventario.'],
                [],
            ];
        }

        /*
         * Compatibilidad con la base real:
         * La tabla movimientos_almacen existe, pero no necesariamente tiene las columnas
         * tipo_movimiento, cantidad u observacion.
         * Por eso cada columna se detecta antes de armar el SELECT.
         */
        $idColumn = collect(['id_movimiento', 'id', 'id_mov', 'id_movimiento_almacen'])
            ->first(fn ($column) => Schema::hasColumn($movementTable, $column));

        $dateColumn = collect(['fecha_movimiento', 'created_at', 'updated_at', 'fecha', 'fec_movimiento', 'data_movimento', 'data_movimiento'])
            ->first(fn ($column) => Schema::hasColumn($movementTable, $column));

        $userColumn = collect(['id_user', 'user_id', 'id_usuario', 'usuario_id', 'id_responsable'])
            ->first(fn ($column) => Schema::hasColumn($movementTable, $column));

        $itemColumn = collect(['id_item', 'item_id', 'id_almacen', 'almacen_id', 'id_producto', 'produto_id', 'producto_id'])
            ->first(fn ($column) => Schema::hasColumn($movementTable, $column));

        $typeColumn = collect([
                'tipo_movimiento',
                'tipo',
                'movimiento',
                'operacion',
                'accion',
                'tipo_operacion',
                'tipo_registro',
                'clase_movimiento',
            ])
            ->first(fn ($column) => Schema::hasColumn($movementTable, $column));

        $quantityColumn = collect(['cantidad', 'qty', 'stock_movimiento', 'quantidade', 'cant', 'qtd'])
            ->first(fn ($column) => Schema::hasColumn($movementTable, $column));

        $noteColumn = collect(['observacion', 'observaciones', 'descripcion', 'detalle', 'motivo', 'nota', 'comentario'])
            ->first(fn ($column) => Schema::hasColumn($movementTable, $column));

        if (! $idColumn || ! $dateColumn) {
            return [
                'Reporte de movimiento de inventario',
                collect(),
                $columns,
                [
                    'error' => 'La tabla ' . $movementTable . ' no tiene columnas mínimas reconocidas para generar el reporte.',
                    'requiere' => 'Debe existir una columna ID y una columna de fecha.',
                ],
                [],
            ];
        }

        $query = DB::table($movementTable . ' as m')
            ->whereBetween('m.' . $dateColumn, [$period['from'], $period['to']]);

        if ($userId > 0 && $userColumn) {
            $query->where('m.' . $userColumn, $userId);
        }

        if ($userColumn && Schema::hasTable('user')) {
            $query->leftJoin('user as u', 'u.id_user', '=', 'm.' . $userColumn);
            $usuarioSelect = DB::raw("NULLIF(TRIM(CONCAT(COALESCE(u.nom_user, ''), ' ', COALESCE(u.apel_user, ''))), '') as usuario");
        } else {
            $usuarioSelect = DB::raw("'' as usuario");
        }

        if ($itemColumn && Schema::hasTable('almacen')) {
            $query->leftJoin('almacen as a', 'a.id_item', '=', 'm.' . $itemColumn);
            $itemSelect = DB::raw("COALESCE(a.nombre, CONCAT('Item #', m." . $itemColumn . ")) as item");
        } else {
            $itemSelect = DB::raw("'' as item");
        }

        $rows = $query
            ->select([
                DB::raw('m.' . $idColumn . ' as id_movimiento'),
                DB::raw('m.' . $dateColumn . ' as fecha_movimiento'),
                $usuarioSelect,
                $itemSelect,
                DB::raw(($typeColumn ? 'm.' . $typeColumn : "'Movimiento'") . ' as tipo_movimiento'),
                DB::raw(($quantityColumn ? 'm.' . $quantityColumn : '0') . ' as cantidad'),
                DB::raw(($noteColumn ? 'm.' . $noteColumn : "''") . ' as observacion'),
            ])
            ->orderByDesc('m.' . $dateColumn)
            ->get()
            ->map(function ($row) {
                $row->usuario = $row->usuario ?: '-';
                $row->item = $row->item ?: '-';
                $row->tipo_movimiento = $row->tipo_movimiento ?: 'Movimiento';
                $row->cantidad = $row->cantidad ?? 0;
                $row->observacion = $row->observacion ?: '-';

                return $row;
            });

        $summary = [
            'periodo' => $period['label'],
            'tabla_usada' => $movementTable,
            'total_movimientos' => $rows->count(),
            'entradas' => $rows->filter(fn ($row) => Str::contains(Str::lower((string) $row->tipo_movimiento), ['entrada', 'ingreso', 'alta', 'add']))->count(),
            'salidas' => $rows->filter(fn ($row) => Str::contains(Str::lower((string) $row->tipo_movimiento), ['salida', 'egreso', 'baja', 'remove']))->count(),
        ];

        return ['Reporte de movimiento de inventario', $rows, $columns, $summary, []];
    }



    private function safeColumnExpression(string $table, string $column, string $alias, string $fallback): string
    {
        if (Schema::hasColumn($table, $column)) {
            return $alias . '.' . $column;
        }

        return $fallback;
    }

    private function usersList(): Collection
    {
        if (! Schema::hasTable('user')) {
            return collect();
        }

        return DB::table('user')
            ->select([
                'id_user',
                DB::raw("TRIM(CONCAT(COALESCE(nom_user, ''), ' ', COALESCE(apel_user, ''))) as nombre"),
            ])
            ->where('status_user', 1)
            ->orderBy('nom_user')
            ->get()
            ->map(function ($user) {
                $user->nombre = $user->nombre ?: ('Usuario #' . $user->id_user);
                return $user;
            });
    }

    private function csvExport(string $title, Collection $rows, Collection $columns): StreamedResponse
    {
        $filename = Str::slug($title) . '_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows, $columns) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, $columns->values()->all(), ';');

            foreach ($rows as $row) {
                $array = (array) $row;
                fputcsv($out, $columns->keys()->map(fn ($key) => $this->stringValue($array[$key] ?? ''))->all(), ';');
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function pdfExport(string $title, Collection $rows, Collection $columns, Request $request, array $summary): Response
    {
        $html = view('reports.pdf', [
            'reportTitle' => $title,
            'reportSubtitle' => 'Exportación completa de datos filtrados',
            'rows' => $rows,
            'columns' => $columns,
            'filters' => $request->query(),
            'summary' => $summary,
            'generatedAt' => now(),
            'generatedBy' => auth()->user(),
        ])->render();

        $filename = Str::slug($title) . '_' . now()->format('Ymd_His') . '.pdf';

        if (class_exists(\Dompdf\Dompdf::class)) {
            $dompdf = new \Dompdf\Dompdf([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
            ]);

            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();

            return response($dompdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]);
        }

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . Str::replaceLast('.pdf', '.html', $filename) . '"',
        ]);
    }

    private function stringValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('d/m/Y H:i:s');
        }

        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return (string) $value;
    }
}
