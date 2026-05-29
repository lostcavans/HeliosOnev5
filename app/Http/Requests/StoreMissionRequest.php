<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'nom_mis' => ['nullable', 'string', 'max:100'],
            'des_mis' => ['required', 'string', 'max:200'],
            'nivel_mis' => ['required', 'in:baja,media,alta,critica'],
            'tipo_mis' => ['required', 'in:rescate,busqueda,evacuacion,incendio,medica,entrenamiento,otra'],
            'ubicacion_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'ubicacion_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'id_grupo' => ['required', 'exists:grupo,id_grupo'],
        ];
    }
}
