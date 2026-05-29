<?php

namespace App\Http\Controllers;

use App\Models\HeliosNotification;
use App\Models\Role;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        $notifications = collect();

        if (Schema::hasTable('notification')) {
            $query = HeliosNotification::query();

            if (Schema::hasColumn('notification', 'date_create')) {
                $query->orderByDesc('date_create');
            } elseif (Schema::hasColumn('notification', 'id_not')) {
                $query->orderByDesc('id_not');
            }

            $notifications = $query->limit(80)->get();
        }

        $roles = collect();

        if (Schema::hasTable('cargo')) {
            $roles = Role::query()
                ->when(Schema::hasColumn('cargo', 'stat_cargo'), fn ($query) => $query->where('stat_cargo', 1))
                ->orderBy('nom_cargo')
                ->get();
        }

        return view('notifications.index', [
            'notifications' => $notifications,
            'roles' => $roles,
        ]);
    }

    public function create(): View
    {
        return $this->index();
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'titulo' => ['nullable', 'string', 'max:120'],
            'msg' => ['required', 'string', 'max:2000'],
            'date_end' => ['required', 'date', 'after_or_equal:today'],
            'target' => ['nullable'],
            'tipo' => ['nullable', 'string', 'max:30'],
            'tipo_aviso' => ['nullable', 'string', 'max:30'],
            'status_not' => ['nullable', 'integer', 'in:0,1'],
        ], [
            'msg.required' => 'El mensaje del aviso es obligatorio.',
            'date_end.required' => 'La fecha final de vigencia es obligatoria.',
            'date_end.after_or_equal' => 'La fecha final no puede ser anterior a la fecha actual.',
        ]);

        $payload = $this->buildPayload($data, true);

        $notification = HeliosNotification::create($payload);

        $audit->log('crear', 'notification', (int) $notification->id_not, $payload);

        return redirect()
            ->route('notifications.index')
            ->with('success', 'Aviso publicado correctamente para todos los usuarios.');
    }

    public function show(HeliosNotification $aviso): View
    {
        return $this->index();
    }

    public function edit(HeliosNotification $aviso): View
    {
        $notifications = collect();

        if (Schema::hasTable('notification')) {
            $query = HeliosNotification::query();

            if (Schema::hasColumn('notification', 'date_create')) {
                $query->orderByDesc('date_create');
            } elseif (Schema::hasColumn('notification', 'id_not')) {
                $query->orderByDesc('id_not');
            }

            $notifications = $query->limit(80)->get();
        }

        $roles = collect();

        if (Schema::hasTable('cargo')) {
            $roles = Role::query()
                ->when(Schema::hasColumn('cargo', 'stat_cargo'), fn ($query) => $query->where('stat_cargo', 1))
                ->orderBy('nom_cargo')
                ->get();
        }

        return view('notifications.index', [
            'notifications' => $notifications,
            'roles' => $roles,
            'editingNotification' => $aviso,
        ]);
    }

    public function update(Request $request, HeliosNotification $aviso, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'titulo' => ['nullable', 'string', 'max:120'],
            'msg' => ['required', 'string', 'max:2000'],
            'date_end' => ['required', 'date', 'after_or_equal:today'],
            'target' => ['nullable'],
            'tipo' => ['nullable', 'string', 'max:30'],
            'tipo_aviso' => ['nullable', 'string', 'max:30'],
            'status_not' => ['nullable', 'integer', 'in:0,1'],
        ], [
            'msg.required' => 'El mensaje del aviso es obligatorio.',
            'date_end.required' => 'La fecha final de vigencia es obligatoria.',
            'date_end.after_or_equal' => 'La fecha final no puede ser anterior a la fecha actual.',
        ]);

        $payload = $this->buildPayload($data, false);

        $aviso->update($payload);

        $audit->log('actualizar', 'notification', (int) $aviso->id_not, $payload);

        return redirect()
            ->route('notifications.index')
            ->with('success', 'Aviso actualizado correctamente.');
    }

    public function destroy(HeliosNotification $aviso, AuditService $audit): RedirectResponse
    {
        if (Schema::hasColumn('notification', 'status_not')) {
            $aviso->update([
                'status_not' => 0,
            ]);
        } else {
            $aviso->delete();
        }

        $audit->log('desactivar', 'notification', (int) $aviso->id_not);

        return redirect()
            ->route('notifications.index')
            ->with('success', 'Aviso desactivado correctamente.');
    }

    private function buildPayload(array $data, bool $creating): array
    {
        $user = auth()->user();

        $tipo = $data['tipo'] ?? null;

        if (! empty($data['tipo_aviso']) && empty($tipo)) {
            $tipo = $data['tipo_aviso'];
        }

        /*
         * Regla funcional:
         * Los avisos registrados por administradores deben ser vistos por todos.
         *
         * Importante:
         * En la tabla notification, la columna target es INTEGER.
         * Por eso NO se puede guardar "all".
         *
         * Convención segura:
         * target = 0 significa "todos".
         */
        $target = $this->normalizeTarget($data['target'] ?? 0);

        $payload = [
            'msg' => trim((string) ($data['msg'] ?? '')),
            'date_end' => $data['date_end'],
            'target' => $target,
            'status_not' => (int) ($data['status_not'] ?? 1),
        ];

        if ($creating) {
            $payload['id_user'] = (int) ($user->id_user ?? 0);

            if (Schema::hasColumn('notification', 'date_create')) {
                $payload['date_create'] = now();
            }
        }

        if (Schema::hasColumn('notification', 'titulo')) {
            $payload['titulo'] = $data['titulo'] ?? null;
        }

        if (Schema::hasColumn('notification', 'tipo')) {
            $payload['tipo'] = $tipo ?: 'general';
        }

        return $this->filterNotificationColumns($payload);
    }

    private function normalizeTarget(mixed $target): int
    {
        if ($target === null || $target === '' || $target === 'all' || $target === 'todos') {
            return 0;
        }

        if (is_numeric($target)) {
            return max(0, (int) $target);
        }

        return 0;
    }

    private function filterNotificationColumns(array $payload): array
    {
        if (! Schema::hasTable('notification')) {
            return $payload;
        }

        return collect($payload)
            ->filter(fn ($value, $column) => Schema::hasColumn('notification', (string) $column))
            ->all();
    }
}
