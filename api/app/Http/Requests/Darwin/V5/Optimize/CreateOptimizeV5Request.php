<?php

namespace App\Http\Requests\Darwin\V5\Optimize;

use Illuminate\Foundation\Http\FormRequest;

class CreateOptimizeV5Request extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'configuration.risk_levels' => ['required', 'array'],

            'players' => ['required', 'array'],
            'players.*.min' => ['required', 'numeric', 'min:0'],
            'players.*.max' => ['required', 'numeric', 'min:0'],
            'players.*.id' => ['required'],
            'players.*.name' => ['required', 'string'],
            'players.*.type' => ['required', 'string'],
        ];
    }
}
