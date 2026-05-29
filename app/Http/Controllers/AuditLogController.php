<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator as LengthAwarePaginatorContract;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function index(Request $request): View|Response|StreamedResponse
    {
        $columns = $this->auditColumns();
        $query = $this->auditQuery($request);

        /*
         * PDF completo:
         * No usa la página actual. Usa todos los registros filtrados.
         */
        if ($request->query('format') === 'pdf') {
            $rows = (clone $query)->limit(50000)->get();

            return $this->pdfFromCollection($rows, $columns, 'bitacora_sistema.pdf', $request);
        }

        /*
         * CSV completo:
         * No usa la página actual. Usa todos los registros filtrados.
         */
        if ($request->boolean('export')) {
            $rows = (clone $query)->limit(50000)->get();

            return $this->csvFromCollection($rows, 'bitacora_sistema.csv');
        }

        $logs = $columns->isEmpty()
            ? $this->emptyPaginator($request)
            : $query->paginate($this->perPage($request))->withQueryString();

        return view('audit.index', [
            'logs' => $logs,
            'columns' => $columns,
            'actions' => $this->distinctValues('accion'),
            'tables' => $this->distinctValues('tabla_afectada'),
        ]);
    }

    private function auditQuery(Request $request)
    {
        $table = $this->auditTable();

        if (! $table || ! Schema::hasTable($table)) {
            return DB::table(DB::raw('(select 1 as empty_column) as empty_audit'))->whereRaw('1 = 0');
        }

        $dateColumn = $this->dateColumn();

        $query = DB::table($table);

        if ($request->filled('q')) {
            $q = '%' . $request->query('q') . '%';

            $query->where(function ($sub) use ($q, $table) {
                foreach (['accion', 'tabla_afectada', 'detalles', 'ip_address', 'modulo', 'descripcion'] as $column) {
                    if (Schema::hasColumn($table, $column)) {
                        $sub->orWhere($column, 'like', $q);
                    }
                }
            });
        }

        if ($request->filled('accion') && Schema::hasColumn($table, 'accion')) {
            $query->where('accion', $request->query('accion'));
        }

        if ($request->filled('tabla') && Schema::hasColumn($table, 'tabla_afectada')) {
            $query->where('tabla_afectada', $request->query('tabla'));
        }

        if ($request->filled('user_id') && Schema::hasColumn($table, 'id_user')) {
            $query->where('id_user', $request->query('user_id'));
        }

        if ($dateColumn) {
            if ($request->filled('date_from')) {
                $query->whereDate($dateColumn, '>=', $request->query('date_from'));
            }

            if ($request->filled('date_to')) {
                $query->whereDate($dateColumn, '<=', $request->query('date_to'));
            }

            $query->orderByDesc($dateColumn);
        }

        $idColumn = $this->idColumn();

        if ($idColumn) {
            $query->orderByDesc($idColumn);
        }

        return $query;
    }

    private function pdfFromCollection(Collection $rows, Collection $columns, string $filename, Request $request): Response
    {
        $generatedBy = auth()->user();
        $generatedByName = $this->currentUserName();

        $html = view('audit.pdf', [
            'title' => 'Bitácora del sistema',
            'columns' => $columns,
            /*
             * Enviar ambos nombres para compatibilidad con versiones anteriores
             * y evitar que el PDF quede vacío por usar $logs en vez de $rows.
             */
            'rows' => $rows,
            'logs' => $rows,
            'records' => $rows,
            'generatedAt' => now(),
            'generatedBy' => $generatedBy,
            'generatedByName' => $generatedByName,
            'filters' => $request->except(['page', 'format', 'export']),
            'recordsTotal' => $rows->count(),
            'bomberosLogo' => $this->logoBase64('assets/branding/bomberos-logo.png'),
            'gamlpLogo' => $this->logoBase64('assets/branding/gamlp-logo.png'),
        ])->render();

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
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]);
        }

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    private function csvFromCollection(Collection $collection, string $filename): StreamedResponse
    {
        $rows = $collection
            ->map(fn ($row) => json_decode(json_encode($row), true) ?: [])
            ->values();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            if ($rows->isEmpty()) {
                fputcsv($out, ['sem_dados'], ';');
                fclose($out);
                return;
            }

            $headers = array_keys($rows->first());
            fputcsv($out, $headers, ';');

            foreach ($rows as $row) {
                fputcsv($out, array_map(function ($value) {
                    return is_array($value) || is_object($value)
                        ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                        : $value;
                }, $row), ';');
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function auditColumns(): Collection
    {
        $table = $this->auditTable();

        if (! $table || ! Schema::hasTable($table)) {
            return collect();
        }

        return collect(Schema::getColumnListing($table));
    }

    private function distinctValues(string $column): Collection
    {
        $table = $this->auditTable();

        if (! $table || ! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return collect();
        }

        return DB::table($table)
            ->whereNotNull($column)
            ->distinct()
            ->orderBy($column)
            ->pluck($column)
            ->filter()
            ->values();
    }

    private function auditTable(): ?string
    {
        foreach (['bitacora', 'audit_logs', 'audit_log', 'logs_auditoria'] as $table) {
            if (Schema::hasTable($table)) {
                return $table;
            }
        }

        return null;
    }

    private function dateColumn(): ?string
    {
        $table = $this->auditTable();

        if (! $table) {
            return null;
        }

        foreach (['fecha_accion', 'created_at', 'date_create', 'fecha', 'created'] as $column) {
            if (Schema::hasColumn($table, $column)) {
                return $column;
            }
        }

        return null;
    }

    private function idColumn(): ?string
    {
        $table = $this->auditTable();

        if (! $table) {
            return null;
        }

        foreach (['id_bitacora', 'id', 'id_log', 'id_audit'] as $column) {
            if (Schema::hasColumn($table, $column)) {
                return $column;
            }
        }

        return null;
    }

    private function perPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', 50);

        return in_array($perPage, [25, 50, 100, 200], true) ? $perPage : 50;
    }

    private function currentUserName(): string
    {
        $user = auth()->user();

        if (! $user) {
            return 'Usuario del sistema';
        }

        $name = trim((string) (($user->nom_user ?? '') . ' ' . ($user->apel_user ?? '')));

        if ($name !== '') {
            return $name;
        }

        foreach (['name', 'nombre', 'email_user', 'email', 'usuario'] as $field) {
            if (! empty($user->{$field})) {
                return (string) $user->{$field};
            }
        }

        return 'Usuario del sistema';
    }

    private function logoBase64(string $relativePath): ?string
    {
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
    }

    private function emptyPaginator(Request $request): LengthAwarePaginatorContract
    {
        return new LengthAwarePaginator(
            collect(),
            0,
            $this->perPage($request),
            max(1, (int) $request->query('page', 1)),
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }
}
