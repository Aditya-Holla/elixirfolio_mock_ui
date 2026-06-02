<?php

namespace App\Http\Requests\Darwin\User;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDarwinSavedConfigurationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->savedConfiguration->user_id === auth()->id();
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'min:3', 'unique:darwin_saved_configurations,name,' . $this->route('savedConfiguration')->id],
            'optimization_id' => ['nullable', 'string'],
        ];
    }
}
