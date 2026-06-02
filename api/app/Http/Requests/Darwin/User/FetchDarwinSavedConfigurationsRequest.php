<?php

namespace App\Http\Requests\Darwin\User;

use Illuminate\Foundation\Http\FormRequest;

class FetchDarwinSavedConfigurationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return !auth('sanctum')->guest();
    }

    public function rules(): array
    {
        return [
            //
        ];
    }
}
