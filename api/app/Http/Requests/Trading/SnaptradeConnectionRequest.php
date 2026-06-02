<?php

namespace App\Http\Requests\Trading;

use Illuminate\Foundation\Http\FormRequest;

class SnaptradeConnectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return !auth('sanctum')->guest();
    }

    public function rules(): array
    {
        return [
            'custodian_id' => ['required', 'integer', 'exists:custodians,id'],
            'connection_type' => ['sometimes', 'string', 'in:read,trade'],
        ];
    }
}
