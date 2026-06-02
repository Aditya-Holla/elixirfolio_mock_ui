<?php

namespace App\Http\Requests\Subscription;

use Illuminate\Foundation\Http\FormRequest;

class PlayerSubscriptionTickerAllocationsIntermediateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return isAdmin();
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
            'format' => ['nullable', 'string', 'in:json,excel,csv'],
            'frequency' => ['nullable', 'string', 'in:weekly,quarterly,monthly'],
            'debug' => ['nullable', 'boolean'],
        ];
    }
}
