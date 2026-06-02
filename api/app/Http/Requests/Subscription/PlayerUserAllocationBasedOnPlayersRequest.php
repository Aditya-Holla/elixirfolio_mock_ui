<?php

namespace App\Http\Requests\Subscription;

use Illuminate\Foundation\Http\FormRequest;

class PlayerUserAllocationBasedOnPlayersRequest extends FormRequest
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
            'format' => ['nullable', 'string', 'in:json,spreadsheet,csv'],
            'real_time' => ['nullable', 'boolean'],
            'frequency' => ['nullable', 'string', 'in:weekly,quarterly,monthly'],
            'report_type' => ['nullable', 'string', 'in:complete,level-0,level-1,level-2'],
            'debug' => ['nullable', 'boolean'],
        ];
    }
}
