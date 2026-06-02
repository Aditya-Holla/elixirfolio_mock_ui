<?php

namespace App\Http\Requests\Trading;

use Illuminate\Foundation\Http\FormRequest;

class TradingBotStartRequest extends FormRequest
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
            'name' => ['required', 'string', 'min:4'],
            'ib_username' => ['required', 'string', 'min:5'],
            'ib_password' => ['required', 'string', 'min:5'],
            'is_live' => ['sometimes', 'boolean'],
            'custodian_slug' => ['required', 'string', 'exists:custodians,slug'],
        ];
    }
}
