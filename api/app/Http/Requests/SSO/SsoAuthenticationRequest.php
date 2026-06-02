<?php

namespace App\Http\Requests\SSO;

use Illuminate\Foundation\Http\FormRequest;

class SsoAuthenticationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return !auth('sanctum')->guest();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'app_type' => ['required', 'string', 'in:elf,guru'],
        ];
    }
}
