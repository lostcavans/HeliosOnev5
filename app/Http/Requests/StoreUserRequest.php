<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'foto_user' => ['nullable', 'image', 'max:4096'],
            'nom_user' => ['required', 'string', 'max:50'],
            'apel_user' => ['required', 'string', 'max:50'],
            'CI_user' => ['required', 'string', 'max:20'],
            'fec_nac_user' => ['required', 'date', 'before:today'],
            'nacionalidad' => ['nullable', 'string', 'max:50'],
            'estado_civil' => ['nullable', 'string', 'max:20'],
            'tipo_sangre' => ['nullable', 'string', 'max:5'],
            'gen_user' => ['required', 'integer'],
            'rango' => ['nullable', 'string', 'max:50'],
            'id_cargo' => ['required', 'exists:cargo,id_cargo'],
            'fecha_ingreso' => ['nullable', 'date'],
            'departamento' => ['nullable', 'string', 'max:50'],
            'estacion' => ['nullable', 'string', 'max:100'],
            'turno' => ['nullable', 'string', 'max:50'],
            'dir_user' => ['required', 'string', 'max:100'],
            'cel_user' => ['required', 'string', 'max:20'],
            'cel_emergencia' => ['nullable', 'string', 'max:20'],
            'email_user' => ['required', 'email', 'max:80'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'password_confirmation' => ['required'],
            'confirmacion_datos' => ['accepted'],
            'id_dis' => ['nullable', 'integer'],
        ];
    }
}
