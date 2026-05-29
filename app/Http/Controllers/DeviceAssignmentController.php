<?php

namespace App\Http\Controllers;

use App\Models\DeviceAssignment;
use App\Models\HeliosUser;
use App\Models\InventoryItem;
use App\Services\ArduinoSketchService;
use App\Services\AuditService;
use App\Services\PdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

use Symfony\Component\HttpFoundation\Response;
class DeviceAssignmentController extends Controller
{
    public function index(): View
    {
        $assignments = DeviceAssignment::query()
            ->with(['user', 'item', 'assigner'])
            ->when(Schema::hasColumn('asignacion_equipos_especializados', 'fecha_asignacion'), function ($query) {
                $query->orderByDesc('fecha_asignacion');
            })
            ->paginate(20);

        $users = HeliosUser::query()
            ->with('cargo')
            ->where('status_user', 1)
            ->orderBy('nom_user')
            ->orderBy('apel_user')
            ->get();

        $assignedItemIds = $this->activeAssignedItemIds();

        /*
         * Regra preservada:
         * Solo equipos especializados disponibles y sin asignación activa.
         * No aparecen equipos en_observacion, mantenimiento, danado ni no_calibrado.
         */
        $items = $this->availableSpecializedItemsQuery($assignedItemIds)
            ->orderBy('nombre')
            ->get();

        return view('device-assignments.index', [
            'assignments' => $assignments,
            'users' => $users,
            'items' => $items,
        ]);
    }

    public function create(): View
    {
        return $this->index();
    }

    public function store(
        Request $request,
        ArduinoSketchService $arduinoSketchService,
        PdfService $pdfService,
        AuditService $audit
    ): RedirectResponse {
        $data = $request->validate([
            'id_user' => ['required', 'integer', 'exists:user,id_user'],
            'id_item' => ['required', 'integer', 'exists:almacen,id_item'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = HeliosUser::query()->findOrFail((int) $data['id_user']);
        $item = InventoryItem::query()->findOrFail((int) $data['id_item']);

        if ((int) ($item->id_tipo_inventario ?? 0) !== InventoryItem::TIPO_ESPECIALIZADO) {
            return back()
                ->withErrors(['id_item' => 'Solo se pueden asignar equipos especializados.'])
                ->withInput();
        }

        if (! $this->itemIsAvailableForAssignment($item)) {
            return back()
                ->withErrors(['id_item' => 'Solo se pueden asignar equipos con estado disponible.'])
                ->withInput();
        }

        if ($this->itemHasActiveAssignment((int) $item->id_item)) {
            return back()
                ->withErrors(['id_item' => 'Este equipo especializado ya tiene una asignación activa.'])
                ->withInput();
        }

        try {
            /*
             * Primero genera .ino con ID_USER correcto.
             * Si falla, no registra la asignación.
             */
            $inoPath = $arduinoSketchService->generateForUser($user, $item);
        } catch (\Throwable $e) {
            return back()
                ->withErrors(['id_item' => 'No se pudo generar el archivo Arduino .ino: ' . $e->getMessage()])
                ->withInput();
        }

        try {
            $assignment = DB::transaction(function () use ($data, $user, $item, $inoPath) {
                $payload = $this->assignmentPayload([
                    'id_user' => (int) $user->id_user,
                    'id_item' => (int) $item->id_item,
                    'fecha_asignacion' => now(),
                    'estado' => 'activa',
                    'id_asignador' => (int) (auth()->user()->id_user ?? 0),
                    'observaciones' => $data['observaciones'] ?? null,
                    'ino_path' => $inoPath,
                ]);

                $assignment = DeviceAssignment::query()->create($payload);
                $assignment = $assignment->fresh(['user', 'item', 'assigner']);
/*
                 * No usamos estado_equipo='asignado' porque no existe en tu enum.
                 * El equipo no aparecerá en el select porque tiene asignación activa.
                 */
                if (Schema::hasColumn('almacen', 'id_responsable')) {
                    DB::table('almacen')
                        ->where('id_item', (int) $item->id_item)
                        ->update(['id_responsable' => (int) $user->id_user]);
                }

                return $assignment;
            });

            $audit->log('crear', 'asignacion_equipos_especializados', (int) $assignment->id_asignacion, [
                'id_user' => (int) $user->id_user,
                'id_item' => (int) $item->id_item,
                'ino_path' => $inoPath,
            ]);

            return redirect()
                ->route('device-assignments.index')
                ->with('success', 'Dispositivo asignado correctamente. Archivo .ino generado y comprobante creado.');
        } catch (\Throwable $e) {
            return back()
                ->withErrors(['id_item' => 'No se pudo registrar la asignación: ' . $e->getMessage()])
                ->withInput();
        }
    }

    public function show(int|string $assignment): View
    {
        $assignmentModel = $this->resolveAssignment($assignment);

        return view('device-assignments.show', [
            'assignment' => $assignmentModel,
        ]);
    }

    public function downloadIno(
        int|string $assignment,
        ArduinoSketchService $arduinoSketchService
    ): BinaryFileResponse|RedirectResponse {
        $assignmentModel = $this->resolveAssignment($assignment);

        $path = (string) ($assignmentModel->ino_path ?? '');

        if ($path === '' || (! File::exists($path) && ! is_file($path))) {
            try {
                $path = $arduinoSketchService->generateForUser($assignmentModel->user, $assignmentModel->item);

                if (Schema::hasColumn('asignacion_equipos_especializados', 'ino_path')) {
                    DB::table('asignacion_equipos_especializados')
                        ->where('id_asignacion', (int) $assignmentModel->id_asignacion)
                        ->update(['ino_path' => $path]);
                }
            } catch (\Throwable $e) {
                return back()->withErrors([
                    'ino' => 'El archivo .ino no fue encontrado y no se pudo regenerar: ' . $e->getMessage(),
                ]);
            }
        }

        return response()->download($path, basename($path), [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
            'Pragma' => 'public',
        ]);
    }

    public function unassign(int|string $assignment, AuditService $audit): RedirectResponse
    {
        $assignmentModel = $this->resolveAssignment($assignment);

        if ((string) ($assignmentModel->estado ?? '') === 'inactiva') {
            return redirect()
                ->route('device-assignments.index')
                ->with('success', 'La asignación ya estaba inactiva.');
        }

        DB::transaction(function () use ($assignmentModel, $audit) {
            $payload = $this->assignmentPayload([
                'estado' => 'inactiva',
                'fecha_desasignacion' => now(),
            ]);

            DB::table('asignacion_equipos_especializados')
                ->where('id_asignacion', (int) $assignmentModel->id_asignacion)
                ->update($payload);

            if (Schema::hasColumn('almacen', 'estado_equipo')) {
                DB::table('almacen')
                    ->where('id_item', (int) $assignmentModel->id_item)
                    ->update(['estado_equipo' => 'disponible']);
            }

            if (Schema::hasColumn('almacen', 'id_responsable')) {
                DB::table('almacen')
                    ->where('id_item', (int) $assignmentModel->id_item)
                    ->update(['id_responsable' => null]);
            }

            $audit->log('desasignar', 'asignacion_equipos_especializados', (int) $assignmentModel->id_asignacion, [
                'id_user' => (int) $assignmentModel->id_user,
                'id_item' => (int) $assignmentModel->id_item,
            ]);
        });

        return redirect()
            ->route('device-assignments.index')
            ->with('success', 'Dispositivo desasignado correctamente.');
    }

    public function pdf(int|string $assignment)
    {
        $assignmentModel = $this->resolveAssignment($assignment);

        $html = view('device-assignments.pdf', [
            'assignment' => $assignmentModel,
            'user' => $assignmentModel->user,
            'item' => $assignmentModel->item,
            'inoPath' => $assignmentModel->ino_path ?? null,
            'generatedAt' => now(),
        ])->render();

        $filename = 'comprobante-asignacion-' . ($assignmentModel->id_asignacion ?? 'helios') . '.pdf';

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
         * Fallback sem Dompdf: baixa HTML em vez de abrir página.
         * Para PDF real, instalar barryvdh/laravel-dompdf ou dompdf/dompdf.
         */
        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="comprobante-asignacion-' . ($assignmentModel->id_asignacion ?? 'helios') . '.html"',
        ]);
    }

    private function resolveAssignment(int|string $assignment): DeviceAssignment
    {
        return DeviceAssignment::query()
            ->with(['user', 'item', 'assigner'])
            ->findOrFail((int) $assignment);
    }

    private function availableSpecializedItemsQuery(array $assignedItemIds)
    {
        return InventoryItem::query()
            ->where('id_tipo_inventario', InventoryItem::TIPO_ESPECIALIZADO)
            ->whereRaw("LOWER(TRIM(COALESCE(estado_equipo, ''))) = ?", ['disponible'])
            ->when(! empty($assignedItemIds), function ($query) use ($assignedItemIds) {
                $query->whereNotIn('id_item', $assignedItemIds);
            });
    }

    private function itemIsAvailableForAssignment(InventoryItem $item): bool
    {
        return mb_strtolower(trim((string) ($item->estado_equipo ?? ''))) === 'disponible';
    }

    private function activeAssignedItemIds(): array
    {
        if (! Schema::hasTable('asignacion_equipos_especializados')) {
            return [];
        }

        if (! Schema::hasColumn('asignacion_equipos_especializados', 'id_item')) {
            return [];
        }

        $query = DB::table('asignacion_equipos_especializados');

        if (Schema::hasColumn('asignacion_equipos_especializados', 'estado')) {
            $query->where('estado', 'activa');
        }

        if (Schema::hasColumn('asignacion_equipos_especializados', 'fecha_desasignacion')) {
            $query->whereNull('fecha_desasignacion');
        }

        return $query
            ->pluck('id_item')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function itemHasActiveAssignment(int $itemId): bool
    {
        if (! Schema::hasTable('asignacion_equipos_especializados')) {
            return false;
        }

        if (! Schema::hasColumn('asignacion_equipos_especializados', 'id_item')) {
            return false;
        }

        $query = DB::table('asignacion_equipos_especializados')
            ->where('id_item', $itemId);

        if (Schema::hasColumn('asignacion_equipos_especializados', 'estado')) {
            $query->where('estado', 'activa');
        }

        if (Schema::hasColumn('asignacion_equipos_especializados', 'fecha_desasignacion')) {
            $query->whereNull('fecha_desasignacion');
        }

        return $query->exists();
    }

    private function assignmentPayload(array $data): array
    {
        $allowed = [];

        foreach ($data as $column => $value) {
            if (Schema::hasColumn('asignacion_equipos_especializados', $column)) {
                $allowed[$column] = $value;
            }
        }

        return $allowed;
    }
}
