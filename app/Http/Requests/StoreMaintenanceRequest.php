<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'id_equipo' => ['required', 'exists:almacen,id_item'],
            'tipo_mantenimiento' => ['required', 'in:preventivo,correctivo,predictivo'],
            'descripcion' => ['required', 'string'],
            'fecha_programada' => ['required', 'date', 'after_or_equal:today'],
            'observaciones' => ['nullable', 'string'],
            'costo' => ['nullable', 'numeric', 'min:0'],
            'repuestos_utilizados' => ['nullable', 'string'],
            'tipo_equipo' => ['nullable', 'in:especializado,general'],
        ];
    }
}
