<?php

namespace App\Http\Requests\CargaMasiva;

use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;

class CargarUsuariosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Usuario::class);
    }

    public function rules(): array
    {
        return [
            'archivo' => ['required', 'file', 'extensions:csv,xlsx', 'max:'.config('carga_masiva.max_kb')],
        ];
    }

    public function messages(): array
    {
        return [
            'archivo.extensions' => 'El archivo debe ser CSV o XLSX.',
        ];
    }
}
