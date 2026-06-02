<?php

namespace App\Http\Requests\PlayerGroup;

use Illuminate\Foundation\Http\FormRequest;

class PlayerGroupTickerAllocationsRequest extends FormRequest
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
            'players' => ['nullable', 'array'],
            'format' => ['nullable', 'string', 'in:json,excel,csv'],
            'real_time' => ['nullable', 'boolean'],
            'frequency' => ['nullable', 'string', 'in:weekly,quarterly,monthly'],
            'debug' => ['nullable', 'boolean'],
        ];
    }
}
