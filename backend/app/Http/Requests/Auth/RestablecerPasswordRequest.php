<?php

namespace App\Http\Requests\Auth;

use App\Rules\PasswordSegura;
use Illuminate\Foundation\Http\FormRequest;

class RestablecerPasswordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', new PasswordSegura, 'confirmed'],
        ];
    }
}
