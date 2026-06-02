<?php

namespace App\Http\Requests\InteractiveBrokerGateway;

use Illuminate\Foundation\Http\FormRequest;

class GenerateAuthTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'integer'],
        ];
    }
}
