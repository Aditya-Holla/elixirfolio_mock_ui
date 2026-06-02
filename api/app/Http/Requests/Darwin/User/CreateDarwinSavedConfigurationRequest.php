<?php

namespace App\Http\Requests\Darwin\User;

use Illuminate\Foundation\Http\FormRequest;

class CreateDarwinSavedConfigurationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return !auth('sanctum')->guest();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'unique:darwin_saved_configurations,name'],
            'optimization_id' => ['required', 'string'],
        ];
    }
}
