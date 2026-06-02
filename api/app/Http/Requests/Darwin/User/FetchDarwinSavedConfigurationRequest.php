<?php

namespace App\Http\Requests\Darwin\User;

use Illuminate\Foundation\Http\FormRequest;

class FetchDarwinSavedConfigurationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->savedConfiguration->user_id === auth()->id();
    }

    public function rules(): array
    {
        return [
            //
        ];
    }
}
