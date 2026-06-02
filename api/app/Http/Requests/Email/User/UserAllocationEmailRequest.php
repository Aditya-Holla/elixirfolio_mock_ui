<?php

namespace App\Http\Requests\Email\User;

use Illuminate\Foundation\Http\FormRequest;

class UserAllocationEmailRequest extends FormRequest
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
            'players' => ['nullable', 'array'],
            'real_time' => ['nullable', 'boolean'],
        ];
    }
}
