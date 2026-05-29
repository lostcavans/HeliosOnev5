<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(): View
    {
        $shifts = Shift::query()
            ->orderBy('nombre')
            ->paginate(20);

        return view('shifts.index', [
            'shifts' => $shifts,
        ]);
    }

    public function create(): View
    {
        $shifts = Shift::query()
            ->orderBy('nombre')
            ->paginate(20);

        return view('shifts.index', [
            'shifts' => $shifts,
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:50'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        $shift = Shift::create($data);

        $audit->log('crear', 'turnos', (int) $shift->id_turno, $data);

        return redirect()
            ->route('shifts.index')
            ->with('success', 'Turno creado correctamente.');
    }

    public function show(Shift $turno): View
    {
        return view('shifts.index', [
            'shifts' => collect([$turno]),
        ]);
    }

    public function edit(Shift $turno): View
    {
        $shifts = Shift::query()
            ->orderBy('nombre')
            ->paginate(20);

        return view('shifts.index', [
            'shifts' => $shifts,
            'editingShift' => $turno,
        ]);
    }

    public function update(Request $request, Shift $turno, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:50'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        $turno->update($data);

        $audit->log('actualizar', 'turnos', (int) $turno->id_turno, $data);

        return redirect()
            ->route('shifts.index')
            ->with('success', 'Turno actualizado correctamente.');
    }

    public function destroy(Shift $turno, AuditService $audit): RedirectResponse
    {
        $id = (int) $turno->id_turno;

        $turno->delete();

        $audit->log('eliminar', 'turnos', $id);

        return redirect()
            ->route('shifts.index')
            ->with('success', 'Turno eliminado correctamente.');
    }
}
