<?php

namespace App\Http\Controllers;

use App\Models\Maintenance;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function index(Request $request): View
    {
        $monthParam = (string) $request->query('month', now()->format('Y-m'));

        try {
            $calendarMonth = Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        } catch (\Throwable) {
            $calendarMonth = now()->startOfMonth();
        }

        $start = $calendarMonth->copy()->startOfMonth();
        $end = $calendarMonth->copy()->endOfMonth();

        $calendarEvents = $this->calendarEvents($start, $end);

        $items = DB::table('almacen')
            ->where('id_tipo_inventario', 2)
            ->where(function ($query) {
                $query
                    ->whereIn('estado_equipo', ['mantenimiento', 'danado', 'en_observacion', 'no_calibrado'])
                    ->orWhere('mantenimiento_programado', 1)
                    ->orWhereNotNull('proximo_mantenimiento');
            })
            ->orderByRaw('proximo_mantenimiento IS NULL')
            ->orderBy('proximo_mantenimiento')
            ->orderBy('nombre')
            ->get();

        $maintenances = DB::table('mantenimientos as m')
            ->leftJoin('almacen as a', 'a.id_item', '=', 'm.id_equipo')
            ->leftJoin('user as u', 'u.id_user', '=', 'm.id_tecnico')
            ->select([
                'm.*',
                'a.nombre as equipo_nombre',
                'a.estado_equipo',
                'a.foto_item',
                'u.nom_user',
                'u.apel_user',
            ])
            ->whereNull('m.deleted_at')
            ->orderByDesc('m.fecha_programada')
            ->orderByDesc('m.id_mantenimiento')
            ->paginate(20)
            ->withQueryString();

        return view('maintenance.index', [
            'items' => $items,
            'maintenances' => $maintenances,
            'calendarMonth' => $calendarMonth,
            'calendarEvents' => $calendarEvents,
            'prevMonth' => $calendarMonth->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $calendarMonth->copy()->addMonth()->format('Y-m'),
        ]);
    }

    public function create(): View
    {
        $items = DB::table('almacen')
            ->where('id_tipo_inventario', 2)
            ->orderBy('nombre')
            ->get();

        $repuestos = DB::table('repuestos')
            ->orderBy('nombre')
            ->get();

        return view('maintenance.create', [
            'items' => $items,
            'repuestos' => $repuestos,
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'id_equipo' => ['required', 'integer', 'exists:almacen,id_item'],
            'tipo_mantenimiento' => ['required', 'string', 'in:preventivo,correctivo,predictivo'],
            'fecha_programada' => ['required', 'date'],
            'descripcion' => ['required', 'string'],
            'observaciones' => ['nullable', 'string'],
            'costo' => ['nullable', 'numeric', 'min:0'],
            'repuestos' => ['nullable', 'array'],
            'repuestos.*.id_repuesto' => ['nullable', 'integer', 'exists:repuestos,id_repuesto'],
            'repuestos.*.cantidad' => ['nullable', 'integer', 'min:1'],
        ], [
            'id_equipo.required' => 'Seleccione el equipo que recibirá mantenimiento.',
            'tipo_mantenimiento.required' => 'Seleccione el tipo de mantenimiento.',
            'fecha_programada.required' => 'Seleccione la fecha programada.',
            'descripcion.required' => 'Ingrese la descripción del mantenimiento.',
        ]);

        $equipo = DB::table('almacen')
            ->where('id_item', (int) $data['id_equipo'])
            ->where('id_tipo_inventario', 2)
            ->first();

        if (! $equipo) {
            return back()
                ->withInput()
                ->withErrors('El equipo seleccionado no corresponde a un equipo especializado.');
        }

        $repuestosUtilizados = $this->normalizeSelectedRepuestos($request);

        $idTecnico = (int) (auth()->id() ?: 0);

        $payload = [
            'id_equipo' => (int) $data['id_equipo'],
            'tipo_mantenimiento' => $data['tipo_mantenimiento'],
            'descripcion' => $data['descripcion'],
            'fecha_programada' => $data['fecha_programada'],
            'fecha_realizacion' => null,
            'estado' => 'pendiente',
            'id_tecnico' => $idTecnico ?: null,
            'observaciones' => $data['observaciones'] ?? null,
            'costo' => $data['costo'] ?? null,
            'repuestos_utilizados' => $repuestosUtilizados->isNotEmpty()
                ? $repuestosUtilizados->toJson(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null,
            'created_at' => now(),
            'created_by' => $idTecnico ?: null,
            'tipo_equipo' => 'especializado',
            'updated_at' => now(),
            'updated_by' => $idTecnico ?: null,
        ];

        $id = DB::table('mantenimientos')->insertGetId($payload);

        DB::table('almacen')
            ->where('id_item', (int) $data['id_equipo'])
            ->update([
                'estado_equipo' => 'mantenimiento',
                'mantenimiento_programado' => 1,
                'proximo_mantenimiento' => $data['fecha_programada'],
                'updated_at' => now(),
            ]);

        $audit->log('crear', 'mantenimientos', $id, $payload);

        return redirect()
            ->route('maintenance.index')
            ->with('success', 'Mantenimiento programado correctamente.');
    }

    public function show(Maintenance $maintenance): View
    {
        return view('maintenance.show', [
            'maintenance' => $maintenance->load(['item', 'technician']),
        ]);
    }

    /**
     * Finaliza el mantenimiento, dispara la descarga del PDF y vuelve automáticamente
     * al inicio del módulo de mantenimiento.
     */
    public function finish(Maintenance $maintenance, AuditService $audit): View|RedirectResponse
    {
        $idUser = auth()->id();

        $current = DB::table('mantenimientos')
            ->where('id_mantenimiento', $maintenance->id_mantenimiento)
            ->first();

        if (! $current) {
            return redirect()
                ->route('maintenance.index')
                ->withErrors('No se encontró el mantenimiento seleccionado.');
        }

        /*
         * Evita descontar repuestos dos veces si alguien vuelve a presionar finalizar
         * o recarga una solicitud anterior.
         */
        if ((string) ($current->estado ?? '') === 'completado') {
            return view('maintenance.finish-download', [
                'pdfUrl' => route('maintenance.pdf', $maintenance->id_mantenimiento),
                'returnUrl' => route('maintenance.index'),
                'maintenanceId' => (int) $maintenance->id_mantenimiento,
            ]);
        }

        $repuestosUtilizados = $this->decodeRepuestosUtilizados($current->repuestos_utilizados ?? null);

        /*
         * Validación previa de stock.
         * Si falta stock, no finaliza y no cambia el estado del equipo.
         */
        foreach ($repuestosUtilizados as $repuestoUsado) {
            $idRepuesto = (int) ($repuestoUsado['id_repuesto'] ?? 0);
            $cantidadUsada = max(1, (int) ($repuestoUsado['cantidad'] ?? 1));

            if ($idRepuesto <= 0) {
                continue;
            }

            $repuesto = DB::table('repuestos')
                ->where('id_repuesto', $idRepuesto)
                ->first();

            if (! $repuesto) {
                return redirect()
                    ->route('maintenance.index')
                    ->withErrors('No se pudo finalizar: uno de los repuestos utilizados ya no existe en la base de datos.');
            }

            if ((int) ($repuesto->cantidad ?? 0) < $cantidadUsada) {
                return redirect()
                    ->route('maintenance.index')
                    ->withErrors(
                        'No se pudo finalizar: stock insuficiente del repuesto "' .
                        ($repuesto->nombre ?? ('ID ' . $idRepuesto)) .
                        '". Disponible: ' . (int) ($repuesto->cantidad ?? 0) .
                        ', requerido: ' . $cantidadUsada . '.'
                    );
            }
        }

        DB::transaction(function () use ($maintenance, $current, $idUser, $repuestosUtilizados, $audit) {
            /*
             * Descuento real de stock en tabla repuestos.
             */
            foreach ($repuestosUtilizados as $repuestoUsado) {
                $idRepuesto = (int) ($repuestoUsado['id_repuesto'] ?? 0);
                $cantidadUsada = max(1, (int) ($repuestoUsado['cantidad'] ?? 1));

                if ($idRepuesto <= 0) {
                    continue;
                }

                DB::table('repuestos')
                    ->where('id_repuesto', $idRepuesto)
                    ->decrement('cantidad', $cantidadUsada);
            }

            DB::table('mantenimientos')
                ->where('id_mantenimiento', $maintenance->id_mantenimiento)
                ->update([
                    'estado' => 'completado',
                    'fecha_realizacion' => now()->toDateString(),
                    'updated_by' => $idUser,
                    'updated_at' => now(),
                ]);

            DB::table('almacen')
                ->where('id_item', $current->id_equipo)
                ->update([
                    'estado_equipo' => 'disponible',
                    'mantenimiento_programado' => 0,
                    'proximo_mantenimiento' => null,
                    'updated_at' => now(),
                ]);

            $audit->log('finalizar', 'mantenimientos', (int) $maintenance->id_mantenimiento, [
                'repuestos_descontados' => $repuestosUtilizados,
            ]);
        });

        return view('maintenance.finish-download', [
            'pdfUrl' => route('maintenance.pdf', $maintenance->id_mantenimiento),
            'returnUrl' => route('maintenance.index'),
            'maintenanceId' => (int) $maintenance->id_mantenimiento,
        ]);
    }

    /**
     * Decodifica los repuestos guardados en mantenimientos.repuestos_utilizados.
     */
    private function decodeRepuestosUtilizados(?string $value): array
    {
        if (! $value) {
            return [];
        }

        $decoded = json_decode($value, true);

        if (! is_array($decoded)) {
            return [];
        }

        return collect($decoded)
            ->filter(fn ($row) => is_array($row) && ! empty($row['id_repuesto']) && ! empty($row['cantidad']))
            ->map(fn ($row) => [
                'id_repuesto' => (int) $row['id_repuesto'],
                'nombre' => $row['nombre'] ?? null,
                'modelo_compatible' => $row['modelo_compatible'] ?? null,
                'cantidad' => max(1, (int) $row['cantidad']),
                'ubicacion' => $row['ubicacion'] ?? null,
            ])
            ->values()
            ->all();
    }

    /**
     * Descarga directa del PDF membretado.
     *
     * Antes era stream/visualização. Agora retorna attachment para baixar.
     */
    public function pdf(Maintenance $maintenance): Response
    {
        $record = DB::table('mantenimientos as m')
            ->leftJoin('almacen as a', 'a.id_item', '=', 'm.id_equipo')
            ->leftJoin('user as u', 'u.id_user', '=', 'm.id_tecnico')
            ->select([
                'm.*',
                'a.nombre as equipo_nombre',
                'a.descripcion as equipo_descripcion',
                'a.categoria as equipo_categoria',
                'a.ubicacion as equipo_ubicacion',
                'a.estado_equipo',
                'a.foto_item',
                'u.nom_user',
                'u.apel_user',
                'u.email_user',
            ])
            ->where('m.id_mantenimiento', $maintenance->id_mantenimiento)
            ->first();

        if (! $record) {
            abort(404);
        }

        $html = view('pdf.maintenance', [
            'maintenance' => $maintenance->load(['item', 'technician']),
            'record' => $record,
            'generatedAt' => now(),
            'generatedBy' => auth()->user(),
            'bomberosLogo' => $this->logoBase64('assets/branding/bomberos-logo.png'),
            'gamlpLogo' => $this->logoBase64('assets/branding/gamlp-logo.png'),
        ])->render();

        $filename = 'hoja-mantenimiento-' . $maintenance->id_mantenimiento . '.pdf';

        if (class_exists(\Dompdf\Dompdf::class)) {
            $dompdf = new \Dompdf\Dompdf([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
            ]);

            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            return response($dompdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'private, max-age=0, must-revalidate',
                'Pragma' => 'public',
            ]);
        }

        /*
         * Fallback sem Dompdf:
         * Gera HTML imprimível. Não é PDF real, mas evita erro fatal.
         */
        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    private function calendarEvents(Carbon $start, Carbon $end): Collection
    {
        $maintenanceEvents = DB::table('mantenimientos as m')
            ->leftJoin('almacen as a', 'a.id_item', '=', 'm.id_equipo')
            ->select([
                'm.id_mantenimiento',
                'm.fecha_programada',
                'm.estado',
                'm.tipo_mantenimiento',
                'a.nombre as equipo_nombre',
            ])
            ->whereNull('m.deleted_at')
            ->whereBetween('m.fecha_programada', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->map(function ($row) {
                return [
                    'date' => $row->fecha_programada,
                    'type' => 'maintenance',
                    'status' => $row->estado,
                    'title' => ($row->equipo_nombre ?? 'Equipo') . ' · ' . ucfirst((string) $row->tipo_mantenimiento),
                    'url' => route('maintenance.index') . '#maintenance-' . $row->id_mantenimiento,
                ];
            });

        $equipmentEvents = DB::table('almacen')
            ->select([
                'id_item',
                'nombre',
                'estado_equipo',
                'proximo_mantenimiento',
            ])
            ->where('id_tipo_inventario', 2)
            ->whereNotNull('proximo_mantenimiento')
            ->whereBetween('proximo_mantenimiento', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->map(function ($row) {
                return [
                    'date' => $row->proximo_mantenimiento,
                    'type' => 'equipment_due',
                    'status' => $row->estado_equipo,
                    'title' => 'Programado: ' . $row->nombre,
                    'url' => route('maintenance.create', ['id_equipo' => $row->id_item, 'fecha' => $row->proximo_mantenimiento]),
                ];
            });

        return $maintenanceEvents
            ->concat($equipmentEvents)
            ->sortBy('date')
            ->values();
    }

    private function normalizeSelectedRepuestos(Request $request): Collection
    {
        $raw = collect($request->input('repuestos', []))
            ->filter(fn ($row) => ! empty($row['id_repuesto']) && ! empty($row['cantidad']))
            ->map(function ($row) {
                return [
                    'id_repuesto' => (int) $row['id_repuesto'],
                    'cantidad' => max(1, (int) $row['cantidad']),
                ];
            })
            ->values();

        if ($raw->isEmpty()) {
            return collect();
        }

        $ids = $raw->pluck('id_repuesto')->unique()->values();

        $repuestos = DB::table('repuestos')
            ->whereIn('id_repuesto', $ids)
            ->get()
            ->keyBy('id_repuesto');

        return $raw
            ->filter(fn ($row) => $repuestos->has($row['id_repuesto']))
            ->map(function ($row) use ($repuestos) {
                $repuesto = $repuestos->get($row['id_repuesto']);

                return [
                    'id_repuesto' => (int) $repuesto->id_repuesto,
                    'nombre' => $repuesto->nombre,
                    'modelo_compatible' => $repuesto->modelo_compatible,
                    'cantidad' => (int) $row['cantidad'],
                    'ubicacion' => $repuesto->ubicacion,
                ];
            })
            ->values();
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
}
