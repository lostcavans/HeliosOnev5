<?php

namespace App\Http\Controllers;

use App\Models\HeliosUser;
use App\Models\Role;
use App\Models\Shift;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

use Illuminate\Support\Facades\DB;
class UserController extends Controller
{
    private const LATAM_COUNTRIES = [
        'Argentina', 'Bolivia', 'Brasil', 'Chile', 'Colombia', 'Costa Rica', 'Cuba',
        'Ecuador', 'El Salvador', 'Guatemala', 'Honduras', 'México', 'Nicaragua',
        'Panamá', 'Paraguay', 'Perú', 'República Dominicana', 'Uruguay', 'Venezuela', 'Otro',
    ];

    private const BOLIVIA_DEPARTMENTS = [
        'La Paz', 'Cochabamba', 'Santa Cruz', 'Oruro', 'Potosí', 'Chuquisaca', 'Tarija', 'Beni', 'Pando', 'Otro',
    ];

    private const SRAS_RANGES = [
        'Aspirante', 'Voluntario', 'Bombero', 'Bombero Primero', 'Cabo', 'Sargento Segundo',
        'Sargento Primero', 'Suboficial', 'Teniente', 'Capitán', 'Mayor', 'Comandante',
        'Médico', 'Paramédico', 'Técnico', 'Administrativo', 'Otro',
    ];


    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'cargo' => (string) $request->query('cargo', ''),
            'grupo' => (string) $request->query('grupo', ''),
            'turno' => (string) $request->query('turno', ''),
            'sort' => (string) $request->query('sort', 'nombre'),
            'direction' => strtolower((string) $request->query('direction', 'asc')) === 'desc' ? 'desc' : 'asc',
        ];

        $allowedSorts = ['nombre', 'ci', 'cargo', 'turno', 'grupo', 'celular', 'estado'];
        if (! in_array($filters['sort'], $allowedSorts, true)) {
            $filters['sort'] = 'nombre';
        }

        $usersQuery = HeliosUser::query()
            ->with(['cargo', 'groups']);

        if ($filters['q'] !== '') {
            $search = $filters['q'];

            $usersQuery->where(function ($query) use ($search) {
                $query->where('nom_user', 'like', '%' . $search . '%')
                    ->orWhere('apel_user', 'like', '%' . $search . '%')
                    ->orWhere('email_user', 'like', '%' . $search . '%')
                    ->orWhere('CI_user', 'like', '%' . $search . '%')
                    ->orWhere('cel_user', 'like', '%' . $search . '%')
                    ->orWhereRaw("CONCAT(COALESCE(nom_user, ''), ' ', COALESCE(apel_user, '')) LIKE ?", ['%' . $search . '%']);
            });
        }

        if ($filters['cargo'] !== '') {
            $usersQuery->where('id_cargo', (int) $filters['cargo']);
        }

        if ($filters['turno'] !== '') {
            $usersQuery->where('turno', $filters['turno']);
        }

        if ($filters['grupo'] !== '') {
            $groupId = (int) $filters['grupo'];

            $usersQuery->whereExists(function ($query) use ($groupId) {
                $query->select(DB::raw(1))
                    ->from('user_grup as ug')
                    ->whereColumn('ug.id_user', 'user.id_user')
                    ->where('ug.id_grupo', $groupId);
            });
        }

        $direction = $filters['direction'];

        match ($filters['sort']) {
            'ci' => $usersQuery->orderBy('CI_user', $direction),
            'cargo' => $usersQuery->orderByRaw(
                "(SELECT c.nom_cargo FROM cargo c WHERE c.id_cargo = user.id_cargo LIMIT 1) {$direction}"
            ),
            'turno' => $usersQuery->orderBy('turno', $direction),
            'grupo' => $usersQuery->orderByRaw(
                "(SELECT g.nom_grup FROM user_grup ug INNER JOIN grupo g ON g.id_grupo = ug.id_grupo WHERE ug.id_user = user.id_user ORDER BY g.nom_grup LIMIT 1) {$direction}"
            ),
            'celular' => $usersQuery->orderBy('cel_user', $direction),
            'estado' => $usersQuery->orderBy('status_user', $direction),
            default => $usersQuery->orderBy('nom_user', $direction)->orderBy('apel_user', $direction),
        };

        if ($filters['sort'] !== 'nombre') {
            $usersQuery->orderBy('nom_user')->orderBy('apel_user');
        }

        $users = $usersQuery
            ->paginate(20)
            ->appends($request->query());

        return view('users.index', $this->viewData([
            'users' => $users,
            'filters' => $filters,
        ]));
    }


    public function create(): View
    {
        return view('users.create', $this->viewData());
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validate($this->storeRules(), $this->validationMessages());

        unset($data['password_confirmation'], $data['confirmacion_datos']);

        if ($request->hasFile('foto_user')) {
            $data['foto_user'] = $request->file('foto_user')->store('uploads/users', 'public');
        }

        // Fecha de ingreso siempre es la fecha real del registro.
        $data['fecha_ingreso'] = now()->toDateString();
        $data['pass_user'] = Hash::make((string) $request->password);
        $data['status_user'] = 1;
        $data['id_dis'] = $data['id_dis'] ?? 0;
        $data['created_by'] = auth()->user()->id_user ?? auth()->id();

        unset($data['password']);

        $user = HeliosUser::create($this->filterUserColumns($data));

        $audit->log('crear', 'user', (int) $user->id_user, [
            'id_user' => (int) $user->id_user,
            'nom_user' => $user->nom_user,
            'apel_user' => $user->apel_user,
            'id_cargo' => $user->id_cargo,
        ]);

        return redirect()->route('users.index')->with('success', 'Funcionario registrado correctamente.');
    }

    public function show(HeliosUser $usuario): View
    {
        return view('users.edit', $this->viewData([
            'user' => $usuario->load(['cargo', 'groups']),
            'readonly' => true,
        ]));
    }

    public function edit(HeliosUser $usuario): View
    {
        return view('users.edit', $this->viewData([
            'user' => $usuario->load(['cargo', 'groups']),
            'readonly' => false,
        ]));
    }

    public function update(Request $request, HeliosUser $usuario, AuditService $audit): RedirectResponse
    {
        if ($this->isProtectedSuperAdmin($usuario) && ! $this->currentUserCanManageSuperAdmin($usuario)) {
            return redirect()->route('users.index')->withErrors(['usuario' => 'Los datos del Super_ADM están protegidos.']);
        }

        $data = $request->validate($this->updateRules($usuario), $this->validationMessages());

        // La fecha de ingreso no se edita: queda como fecha original de registro.
        unset($data['fecha_ingreso'], $data['password_confirmation']);

        if ($this->isProtectedSuperAdmin($usuario)) {
            $data['status_user'] = 1;
        }

        if ($request->filled('password')) {
            $data['pass_user'] = Hash::make((string) $request->password);
        }

        unset($data['password']);

        if ($request->hasFile('foto_user')) {
            $data['foto_user'] = $request->file('foto_user')->store('uploads/users', 'public');
        }

        $usuario->update($this->filterUserColumns($data));

        $audit->log('editar', 'user', (int) $usuario->id_user, [
            'id_user' => (int) $usuario->id_user,
            'nom_user' => $usuario->nom_user,
            'apel_user' => $usuario->apel_user,
            'id_cargo' => $usuario->id_cargo,
        ]);

        return redirect()->route('users.index')->with('success', 'Usuario actualizado correctamente.');
    }

    public function destroy(HeliosUser $usuario, AuditService $audit): RedirectResponse
    {
        if ($this->isProtectedSuperAdmin($usuario)) {
            return redirect()->route('users.index')->withErrors(['usuario' => 'El usuario Super_ADM no puede ser inactivado.']);
        }

        $payload = ['status_user' => 0];

        if (Schema::hasColumn('user', 'status_observaciones')) {
            $payload['status_observaciones'] = request('status_observaciones', 'Usuario inactivado desde ABM de usuarios.');
        }

        $usuario->update($payload);

        $audit->log('desactivar', 'user', (int) $usuario->id_user, [
            'id_user' => (int) $usuario->id_user,
            'nom_user' => $usuario->nom_user,
            'apel_user' => $usuario->apel_user,
        ]);

        return redirect()->route('users.index')->with('success', 'Usuario inactivado correctamente.');
    }

    public function photo(HeliosUser $usuario): BinaryFileResponse|Response
    {
        if ($this->isProtectedSuperAdmin($usuario) && ! $this->currentUserCanManageSuperAdmin($usuario)) {
            abort(403, 'Foto protegida.');
        }

        $path = $usuario->foto_user ?? $usuario->foto_path ?? $usuario->photo ?? null;

        if (! $path) {
            abort(404, 'Foto no registrada.');
        }

        if (str_starts_with((string) $path, 'http://') || str_starts_with((string) $path, 'https://')) {
            abort(404, 'Foto externa no servida por esta ruta.');
        }

        $path = ltrim((string) $path, '/');
        $path = preg_replace('#^storage/#', '', $path);
        $path = preg_replace('#^public/#', '', $path);

        $fullPath = storage_path('app/public/' . $path);

        if (! is_file($fullPath)) {
            abort(404, 'Archivo de foto no encontrado.');
        }

        return response()->file($fullPath, ['Cache-Control' => 'private, max-age=3600']);
    }

    private function viewData(array $extra = []): array
    {
        return array_merge([
            'roles' => $this->activeRoles(),
            'shifts' => $this->activeShifts(),
            'groups' => $this->activeGroups(),
            'nationalities' => self::LATAM_COUNTRIES,
            'departments' => self::BOLIVIA_DEPARTMENTS,
            'ranges' => self::SRAS_RANGES,
            'today' => now()->toDateString(),
            'maxBirthDate' => now()->subYears(18)->toDateString(),
        ], $extra);
    }

    private function storeRules(): array
    {
        return [
            'foto_user' => ['nullable', 'image', 'max:4096'],
            'nom_user' => ['required', 'string', 'min:2', 'max:50', "regex:/^[\\pL\\s'.-]+$/u"],
            'apel_user' => ['required', 'string', 'min:2', 'max:50', "regex:/^[\\pL\\s'.-]+$/u"],
            'CI_user' => ['required', 'string', 'max:8', Rule::unique('user', 'CI_user')],
            'fec_nac_user' => ['required', 'date', 'before_or_equal:' . now()->subYears(18)->toDateString()],
            'nacionalidad' => ['required', 'string', 'max:50', Rule::in(self::LATAM_COUNTRIES)],
            'estado_civil' => ['nullable', 'string', 'max:20'],
            'tipo_sangre' => ['nullable', 'string', 'max:5'],
            'gen_user' => ['required', 'integer', 'in:1,2,3'],
            'rango' => ['nullable', 'string', 'max:50', Rule::in(self::SRAS_RANGES)],
            'id_cargo' => ['required', 'integer', 'exists:cargo,id_cargo'],
            'fecha_ingreso' => ['nullable', 'date'],
            'departamento' => ['required', 'string', 'max:10', Rule::in(self::BOLIVIA_DEPARTMENTS)],
            'estacion' => ['nullable', 'string', 'max:100'],
            'turno' => ['nullable', 'string', 'max:20'],
            'dir_user' => ['required', 'string', 'max:50'],
            'cel_user' => ['required', 'regex:/^[0-9]{8}$/'],
            'cel_emergencia' => ['required', 'regex:/^[0-9]{8,9}$/'],
            'email_user' => ['required', 'email', 'max:80', Rule::unique('user', 'email_user')],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()->symbols()],
            'confirmacion_datos' => ['accepted'],
        ];
    }

    private function updateRules(HeliosUser $usuario): array
    {
        $rules = $this->storeRules();
        $rules['CI_user'] = ['required', 'string', 'max:8', Rule::unique('user', 'CI_user')->ignore($usuario->id_user, 'id_user')];
        $rules['email_user'] = ['required', 'email', 'max:80', Rule::unique('user', 'email_user')->ignore($usuario->id_user, 'id_user')];
        $rules['password'] = ['nullable', 'confirmed', Password::min(10)->mixedCase()->numbers()->symbols()];
        $rules['confirmacion_datos'] = ['nullable'];
        $rules['status_user'] = ['nullable', 'integer', 'in:0,1'];
        $rules['status_observaciones'] = ['nullable', 'string', 'max:1000'];
        return $rules;
    }

    private function validationMessages(): array
    {
        return [
            'nom_user.regex' => 'El nombre no puede contener números ni caracteres inválidos.',
            'apel_user.regex' => 'El apellido no puede contener números ni caracteres inválidos.',
            'nom_user.max' => 'El nombre no puede tener más de 50 caracteres.',
            'apel_user.max' => 'El apellido no puede tener más de 50 caracteres.',
            'fec_nac_user.before_or_equal' => 'El funcionario debe tener al menos 18 años.',
            'nacionalidad.in' => 'Seleccione una nacionalidad válida.',
            'departamento.in' => 'Seleccione un departamento válido de Bolivia.',
            'rango.in' => 'Seleccione un rango válido.',
            'cel_user.regex' => 'El celular debe tener exactamente 8 dígitos numéricos.',
            'cel_emergencia.regex' => 'El teléfono de emergencia debe tener entre 8 y 9 dígitos numéricos.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
            'confirmacion_datos.accepted' => 'Debe confirmar que los datos fueron revisados.',
        ];
    }

    private function activeRoles()
    {
        return Role::query()->where('stat_cargo', 1)->orderBy('peso_acceso')->orderBy('nom_cargo')->get();
    }

    private function activeShifts()
    {
        return Shift::query()->orderBy('nombre')->get();
    }

    private function activeGroups()
    {
        if (! Schema::hasTable('grupo')) {
            return collect();
        }

        return DB::table('grupo')
            ->where('stat_grupo', 1)
            ->orderBy('nom_grup')
            ->get();
    }

    private function filterUserColumns(array $data): array
    {
        if (! Schema::hasTable('user')) {
            return $data;
        }

        return collect($data)->filter(fn ($value, $key) => Schema::hasColumn('user', (string) $key))->all();
    }

    private function isProtectedSuperAdmin(HeliosUser $user): bool
    {
        $user->loadMissing('cargo');
        $cargoName = mb_strtolower((string) ($user->cargo->nom_cargo ?? ''));
        $peso = (int) ($user->cargo->peso_acceso ?? 0);
        return $peso === 3 || str_contains($cargoName, 'super');
    }

    private function currentUserCanManageSuperAdmin(HeliosUser $targetUser): bool
    {
        $current = auth()->user();
        return $current && (int) ($current->id_user ?? 0) === (int) $targetUser->id_user;
    }
}
