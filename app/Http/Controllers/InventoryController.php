<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class InventoryController extends Controller
{
    private const TIPO_GENERAL = 1;
    private const TIPO_ESPECIALIZADO = 2;
    private const TIPO_REPUESTO = 3;

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'general');

        $generalItems = $this->attachImageUrls(
            $this->itemsQuery([self::TIPO_GENERAL, self::TIPO_REPUESTO])
                ->paginate(20, ['*'], 'general_page')
                ->withQueryString()
        );

        $specializedItems = $this->attachImageUrls(
            $this->itemsQuery([self::TIPO_ESPECIALIZADO])
                ->paginate(20, ['*'], 'specialized_page')
                ->withQueryString()
        );

        $movements = $this->movementsQuery()
            ->paginate(15, ['*'], 'movements_page')
            ->withQueryString();

        return view('inventory.index', [
            'tab' => $tab,
            'generalItems' => $generalItems,
            'specializedItems' => $specializedItems,
            'movements' => $movements,
            'categories' => $this->specializedCategories(),
            'generalStockItems' => $this->generalStockItems(),
            'types' => $this->inventoryTypes(),
        ]);
    }

    public function create(Request $request): View
    {
        $type = (string) $request->query('type', 'general');
        $type = in_array($type, ['general', 'specialized'], true) ? $type : 'general';

        return view('inventory.create', [
            'type' => $type,
            'categories' => $this->specializedCategories(),
            'types' => $this->inventoryTypes(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mode = (string) $request->input('inventory_mode', 'general');

        if ($mode === 'specialized') {
            return $this->storeSpecialized($request);
        }

        return $this->storeGeneral($request);
    }

    public function edit(int|string $inventario): View
    {
        $item = $this->findItem((int) $inventario);

        abort_if(! $item, 404, 'Item de inventario no encontrado.');

        return view('inventory.create', [
            'type' => ((int) $item->id_tipo_inventario === self::TIPO_ESPECIALIZADO) ? 'specialized' : 'general',
            'editingItem' => $item,
            'categories' => $this->specializedCategories(),
            'types' => $this->inventoryTypes(),
        ]);
    }

    public function update(Request $request, int|string $inventario): RedirectResponse
    {
        $item = $this->findItem((int) $inventario);

        abort_if(! $item, 404, 'Item de inventario no encontrado.');

        if ((int) $item->id_tipo_inventario === self::TIPO_ESPECIALIZADO) {
            $data = $request->validate([
                'nombre' => ['required', 'string', 'max:100'],
                'descripcion' => ['nullable', 'string'],
                'id_categoria' => ['required', 'integer', 'exists:categorias_almacen,id_categoria'],
                'unidad_medida' => ['required', 'string', 'max:20'],
                'ubicacion' => ['nullable', 'string', 'max:50'],
                'minimo_stock' => ['nullable', 'integer', 'min:0'],
                'estado_equipo' => ['required', 'in:disponible,no_calibrado,mantenimiento,danado,en_observacion'],
                'mantenimiento_programado' => ['nullable', 'boolean'],
                'proximo_mantenimiento' => ['nullable', 'date'],
                'foto_item' => ['nullable', 'image', 'max:4096'],
            ]);

            $category = DB::table('categorias_almacen')
                ->where('id_categoria', (int) $data['id_categoria'])
                ->first();

            $update = $this->onlyExistingAlmacenColumns([
                'nombre' => $data['nombre'],
                'descripcion' => $data['descripcion'] ?? null,
                'id_categoria' => (int) $data['id_categoria'],
                'categoria' => $category->nombre ?? 'Especializado',
                'cantidad' => 1,
                'unidad_medida' => $data['unidad_medida'],
                'ubicacion' => $data['ubicacion'] ?? null,
                'minimo_stock' => $data['minimo_stock'] ?? null,
                'estado_equipo' => $data['estado_equipo'],
                'mantenimiento_programado' => $request->boolean('mantenimiento_programado'),
                'proximo_mantenimiento' => $data['proximo_mantenimiento'] ?? null,
                'updated_at' => now(),
            ]);
        } else {
            $data = $request->validate([
                'id_tipo_inventario' => ['required', 'integer', 'in:1,3'],
                'nombre' => ['required', 'string', 'max:100'],
                'descripcion' => ['nullable', 'string'],
                'cantidad' => ['required', 'integer', 'min:0'],
                'unidad_medida' => ['required', 'string', 'max:20'],
                'ubicacion' => ['nullable', 'string', 'max:50'],
                'minimo_stock' => ['nullable', 'integer', 'min:0'],
                'foto_item' => ['nullable', 'image', 'max:4096'],
            ]);

            $update = $this->onlyExistingAlmacenColumns([
                'id_tipo_inventario' => (int) $data['id_tipo_inventario'],
                'nombre' => $data['nombre'],
                'descripcion' => $data['descripcion'] ?? null,
                'categoria' => ((int) $data['id_tipo_inventario'] === self::TIPO_REPUESTO) ? 'Repuesto' : 'General',
                'id_categoria' => null,
                'cantidad' => (int) $data['cantidad'],
                'unidad_medida' => $data['unidad_medida'],
                'ubicacion' => $data['ubicacion'] ?? null,
                'minimo_stock' => $data['minimo_stock'] ?? null,
                'estado_equipo' => null,
                'updated_at' => now(),
            ]);
        }

        if ($request->hasFile('foto_item') && Schema::hasColumn('almacen', 'foto_item')) {
            $update['foto_item'] = $request->file('foto_item')->store('uploads/inventory', 'public');
        }

        DB::table('almacen')->where('id_item', (int) $inventario)->update($update);
        $this->audit('actualizar', 'almacen', (int) $inventario, $update);

        return redirect()
            ->route('inventory.index', ['tab' => ((int) $item->id_tipo_inventario === self::TIPO_ESPECIALIZADO) ? 'specialized' : 'general'])
            ->with('success', 'Item actualizado correctamente.');
    }

    public function stockIn(Request $request, int|string $item): RedirectResponse
    {
        $inventoryItem = $this->findItem((int) $item);

        abort_if(! $inventoryItem, 404, 'Item de inventario no encontrado.');
        abort_if((int) $inventoryItem->id_tipo_inventario === self::TIPO_ESPECIALIZADO, 422, 'Los equipos especializados no reciben stock masivo; se registran unidad por unidad.');

        $data = $request->validate([
            'cantidad' => ['required', 'integer', 'min:1'],
            'motivo' => ['nullable', 'string', 'max:255'],
            'observaciones' => ['nullable', 'string'],
            'destino' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($inventoryItem, $data) {
            DB::table('almacen')
                ->where('id_item', (int) $inventoryItem->id_item)
                ->increment('cantidad', (int) $data['cantidad'], $this->onlyExistingAlmacenColumns([
                    'updated_at' => now(),
                ]));

            $movement = $this->onlyExistingMovementColumns([
                'id_item' => (int) $inventoryItem->id_item,
                'id_usuario' => $this->currentUserId(),
                'id_tipo' => $this->entryMovementTypeId(),
                'cantidad' => (int) $data['cantidad'],
                'motivo' => $data['motivo'] ?? 'Ingreso de stock',
                'observaciones' => $data['observaciones'] ?? null,
                'id_responsable' => $this->currentUserId(),
                'fecha_movimiento' => now(),
                'destino' => $data['destino'] ?? null,
                'created_at' => now(),
            ]);

            $movementId = DB::table('movimientos_almacen')->insertGetId($movement);
            $this->audit('entrada_stock', 'movimientos_almacen', (int) $movementId, $movement);
        });

        return redirect()
            ->route('inventory.index', ['tab' => 'general'])
            ->with('success', 'Stock ingresado correctamente.');
    }

    public function destroy(int|string $inventario): RedirectResponse
    {
        $item = $this->findItem((int) $inventario);

        abort_if(! $item, 404, 'Item de inventario no encontrado.');

        $hasRelations = DB::table('movimientos_almacen')->where('id_item', (int) $item->id_item)->exists()
            || DB::table('asignacion_equipos_especializados')->where('id_item', (int) $item->id_item)->exists();

        if ($hasRelations) {
            $update = $this->onlyExistingAlmacenColumns([
                'cantidad' => 0,
                'estado_equipo' => ((int) $item->id_tipo_inventario === self::TIPO_ESPECIALIZADO) ? 'danado' : null,
                'updated_at' => now(),
            ]);

            DB::table('almacen')->where('id_item', (int) $item->id_item)->update($update);
            $this->audit('baja_logica', 'almacen', (int) $item->id_item, $update);

            return redirect()
                ->route('inventory.index')
                ->with('success', 'El item tiene movimientos/asignaciones. Se dejó sin stock para no romper historial.');
        }

        DB::table('almacen')->where('id_item', (int) $item->id_item)->delete();
        $this->audit('eliminar', 'almacen', (int) $item->id_item);

        return redirect()
            ->route('inventory.index')
            ->with('success', 'Item eliminado correctamente.');
    }

    public function movementPdf(int|string $movement): Response
    {
        $movementRow = DB::table('movimientos_almacen as m')
            ->leftJoin('almacen as a', 'a.id_item', '=', 'm.id_item')
            ->select('m.*', 'a.nombre as item_nombre', 'a.unidad_medida')
            ->where('m.id_movimiento', (int) $movement)
            ->first();

        abort_if(! $movementRow, 404, 'Movimiento no encontrado.');

        $html = view('inventory.movement-pdf', [
            'movement' => $movementRow,
            'generatedAt' => now(),
            'generatedBy' => auth()->user(),
        ])->render();

        if (class_exists(\Dompdf\Dompdf::class)) {
            $dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true]);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            return response($dompdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="movimiento_' . (int) $movement . '.pdf"',
            ]);
        }

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    private function storeGeneral(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_tipo_inventario' => ['required', 'integer', 'in:1,3'],
            'nombre' => ['required', 'string', 'max:100'],
            'descripcion' => ['nullable', 'string'],
            'cantidad' => ['required', 'integer', 'min:0'],
            'unidad_medida' => ['required', 'string', 'max:20'],
            'ubicacion' => ['nullable', 'string', 'max:50'],
            'minimo_stock' => ['nullable', 'integer', 'min:0'],
            'foto_item' => ['nullable', 'image', 'max:4096'],
        ]);

        $insert = $this->onlyExistingAlmacenColumns([
            'id_tipo_inventario' => (int) $data['id_tipo_inventario'],
            'nombre' => $data['nombre'],
            'descripcion' => $data['descripcion'] ?? null,
            'categoria' => ((int) $data['id_tipo_inventario'] === self::TIPO_REPUESTO) ? 'Repuesto' : 'General',
            'id_categoria' => null,
            'cantidad' => (int) $data['cantidad'],
            'unidad_medida' => $data['unidad_medida'],
            'minimo_stock' => $data['minimo_stock'] ?? null,
            'ubicacion' => $data['ubicacion'] ?? null,
            'estado_equipo' => null,
            'id_responsable' => $this->currentUserId(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($request->hasFile('foto_item') && Schema::hasColumn('almacen', 'foto_item')) {
            $insert['foto_item'] = $request->file('foto_item')->store('uploads/inventory', 'public');
        }

        $id = DB::table('almacen')->insertGetId($insert);
        $this->audit('crear_item_general', 'almacen', (int) $id, $insert);

        if ((int) $data['cantidad'] > 0) {
            DB::table('movimientos_almacen')->insert($this->onlyExistingMovementColumns([
                'id_item' => (int) $id,
                'id_usuario' => $this->currentUserId(),
                'id_tipo' => $this->entryMovementTypeId(),
                'cantidad' => (int) $data['cantidad'],
                'motivo' => 'Alta inicial de item general',
                'observaciones' => null,
                'id_responsable' => $this->currentUserId(),
                'fecha_movimiento' => now(),
                'created_at' => now(),
            ]));
        }

        return redirect()
            ->route('inventory.index', ['tab' => 'general'])
            ->with('success', 'Item general registrado correctamente.');
    }

    private function storeSpecialized(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'descripcion' => ['nullable', 'string'],
            'id_categoria' => ['required', 'integer', 'exists:categorias_almacen,id_categoria'],
            'unidad_medida' => ['required', 'string', 'max:20'],
            'ubicacion' => ['nullable', 'string', 'max:50'],
            'minimo_stock' => ['nullable', 'integer', 'min:0'],
            'estado_equipo' => ['nullable', 'in:disponible,no_calibrado,mantenimiento,danado,en_observacion'],
            'mantenimiento_programado' => ['nullable', 'boolean'],
            'proximo_mantenimiento' => ['nullable', 'date'],
            'foto_item' => ['nullable', 'image', 'max:4096'],
        ]);

        $category = DB::table('categorias_almacen')
            ->where('id_categoria', (int) $data['id_categoria'])
            ->first();

        $insert = $this->onlyExistingAlmacenColumns([
            'id_tipo_inventario' => self::TIPO_ESPECIALIZADO,
            'nombre' => $data['nombre'],
            'descripcion' => $data['descripcion'] ?? null,
            'categoria' => $category->nombre ?? 'Especializado',
            'id_categoria' => (int) $data['id_categoria'],
            'cantidad' => 1,
            'unidad_medida' => $data['unidad_medida'],
            'minimo_stock' => $data['minimo_stock'] ?? null,
            'ubicacion' => $data['ubicacion'] ?? null,
            'estado_equipo' => $data['estado_equipo'] ?? 'no_calibrado',
            'mantenimiento_programado' => $request->boolean('mantenimiento_programado'),
            'proximo_mantenimiento' => $data['proximo_mantenimiento'] ?? null,
            'id_responsable' => $this->currentUserId(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($request->hasFile('foto_item') && Schema::hasColumn('almacen', 'foto_item')) {
            $insert['foto_item'] = $request->file('foto_item')->store('uploads/inventory', 'public');
        }

        $id = DB::table('almacen')->insertGetId($insert);
        $this->audit('crear_equipo_especializado', 'almacen', (int) $id, $insert);

        return redirect()
            ->route('inventory.index', ['tab' => 'specialized'])
            ->with('success', 'Equipo especializado registrado correctamente.');
    }

    private function itemsQuery(array $types)
    {
        $query = DB::table('almacen')
            ->whereIn('id_tipo_inventario', $types)
            ->orderBy('nombre');

        if (Schema::hasTable('categorias_almacen')) {
            $query->leftJoin('categorias_almacen as ca', 'ca.id_categoria', '=', 'almacen.id_categoria')
                ->select('almacen.*', 'ca.nombre as categoria_nombre');
        } else {
            $query->select('almacen.*');
        }

        return $query;
    }

    private function movementsQuery()
    {
        return DB::table('movimientos_almacen as m')
            ->leftJoin('almacen as a', 'a.id_item', '=', 'm.id_item')
            ->select('m.*', 'a.nombre as item_nombre', 'a.unidad_medida')
            ->orderByDesc('m.fecha_movimiento')
            ->orderByDesc('m.id_movimiento');
    }

    private function generalStockItems(): Collection
    {
        return DB::table('almacen')
            ->whereIn('id_tipo_inventario', [self::TIPO_GENERAL, self::TIPO_REPUESTO])
            ->orderBy('nombre')
            ->limit(500)
            ->get();
    }

    private function specializedCategories(): Collection
    {
        if (! Schema::hasTable('categorias_almacen')) {
            return collect();
        }

        return DB::table('categorias_almacen')
            ->when(Schema::hasColumn('categorias_almacen', 'id_tipo'), fn ($q) => $q->where('id_tipo', self::TIPO_ESPECIALIZADO))
            ->when(Schema::hasColumn('categorias_almacen', 'estado'), fn ($q) => $q->where('estado', 'activo'))
            ->orderBy('nombre')
            ->get();
    }

    private function inventoryTypes(): Collection
    {
        if (! Schema::hasTable('tipos_inventario')) {
            return collect([
                (object) ['id_tipo' => 1, 'nombre' => 'General'],
                (object) ['id_tipo' => 2, 'nombre' => 'Especializado'],
                (object) ['id_tipo' => 3, 'nombre' => 'Repuesto'],
            ]);
        }

        return DB::table('tipos_inventario')
            ->when(Schema::hasColumn('tipos_inventario', 'estado'), fn ($q) => $q->where('estado', 'activo'))
            ->orderBy('id_tipo')
            ->get();
    }

    private function findItem(int $id): ?object
    {
        return DB::table('almacen')->where('id_item', $id)->first();
    }

    private function entryMovementTypeId(): int
    {
        if (! Schema::hasTable('tipos_movimiento_almacen')) {
            return 1;
        }

        $id = DB::table('tipos_movimiento_almacen')
            ->when(Schema::hasColumn('tipos_movimiento_almacen', 'es_entrada'), fn ($q) => $q->where('es_entrada', 1))
            ->value('id_tipo');

        return (int) ($id ?: 1);
    }

    private function onlyExistingAlmacenColumns(array $data): array
    {
        return $this->onlyExistingColumns('almacen', $data);
    }

    private function onlyExistingMovementColumns(array $data): array
    {
        return $this->onlyExistingColumns('movimientos_almacen', $data);
    }

    private function onlyExistingColumns(string $table, array $data): array
    {
        if (! Schema::hasTable($table)) {
            return $data;
        }

        $columns = collect(Schema::getColumnListing($table))->flip();

        return collect($data)
            ->filter(fn ($value, $key) => $columns->has((string) $key))
            ->all();
    }

    private function currentUserId(): int
    {
        return (int) (auth()->id() ?: auth()->user()?->id_user ?: 0);
    }

    private function audit(string $action, string $table, ?int $recordId = null, array $details = []): void
    {
        if (! Schema::hasTable('bitacora')) {
            return;
        }

        DB::table('bitacora')->insert($this->onlyExistingColumns('bitacora', [
            'id_user' => $this->currentUserId(),
            'accion' => $action,
            'tabla_afectada' => $table,
            'id_registro_afectado' => $recordId,
            'detalles' => $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'fecha_accion' => now(),
        ]));
    }

    private function attachImageUrls($items)
    {
        if ($items instanceof \Illuminate\Pagination\AbstractPaginator) {
            $items->getCollection()->transform(function ($item) {
                $item->image_url = $this->inventoryImageDataUri($item);
                return $item;
            });

            return $items;
        }

        if ($items instanceof \Illuminate\Support\Collection) {
            return $items->map(function ($item) {
                $item->image_url = $this->inventoryImageDataUri($item);
                return $item;
            });
        }

        return $items;
    }

    private function inventoryImageDataUri(object $item): ?string
    {
        if (! Schema::hasColumn('almacen', 'foto_item')) {
            return null;
        }

        $photo = trim((string) ($item->foto_item ?? ''));

        if ($photo === '') {
            return null;
        }

        if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://')) {
            return $photo;
        }

        $path = $this->resolveInventoryImagePath($photo);

        if (! $path || ! is_file($path)) {
            return null;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/png',
        };

        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
    }

    private function resolveInventoryImagePath(string $photo): ?string
    {
        $clean = $this->cleanInventoryImagePath($photo);

        if ($clean !== '') {
            $candidates = [
                storage_path('app/public/' . $clean),
                storage_path('app/' . $clean),
                public_path('storage/' . $clean),
                public_path($clean),
            ];

            foreach ($candidates as $candidate) {
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }

        $normalizedOriginal = str_replace('\\', '/', trim($photo));

        if (preg_match('#^[A-Za-z]:/#', $normalizedOriginal) && is_file($normalizedOriginal)) {
            return $normalizedOriginal;
        }

        return null;
    }

    private function cleanInventoryImagePath(string $photo): string
    {
        $clean = trim($photo);

        if ($clean === '') {
            return '';
        }

        $clean = str_replace('\\', '/', $clean);
        $clean = ltrim($clean, '/');

        $clean = preg_replace('#^.*?/storage/app/public/#i', '', $clean);
        $clean = preg_replace('#^storage/app/public/#i', '', $clean);
        $clean = preg_replace('#^app/public/#i', '', $clean);
        $clean = preg_replace('#^public/#i', '', $clean);
        $clean = preg_replace('#^storage/#i', '', $clean);

        return $clean ?: '';
    }

}
