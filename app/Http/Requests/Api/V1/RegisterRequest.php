<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Enums\UserRole;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        // route protected by middleware isSuperadmin; allow validation here
        return true;
    }

    public function rules(): array
    {
        $roles = array_map(fn(UserRole $r) => $r->value, UserRole::cases());

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['nullable', Rule::in($roles)],
        ];
    }
}
