<?php

namespace App\Http\Requests\Darwin\V5\PlayerAnalysis;

use Illuminate\Foundation\Http\FormRequest;

class PlayerAnalysisV5Request extends FormRequest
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
            'optimization_id' => ['required', 'string'],
            'period' => ['nullable', 'integer'],
            'period_type' => ['nullable', 'string'],
            'chart_type' => ['nullable', 'string'],
            'sampling_frequency' => ['nullable', 'string'],
            'analysis_type' => ['required', 'string'],
            'risk_level' =>  ['nullable', 'string'],
            'risk_levels' =>  ['nullable', 'array'],
            'indicators' =>  ['nullable', 'array'],
            'include_players' => ['nullable', 'boolean'],
            'initial_investment' => ['nullable', 'numeric'],
            'annual_contribution' => ['nullable', 'numeric'],
            'years' => ['nullable', 'integer'],
            'account_type' => ['nullable', 'string'],
            'withdrawal_amount' => ['nullable', 'numeric'],
            'inflation_rate' => ['nullable', 'numeric'],
            'management_fee' => ['nullable', 'numeric'],
            'replay_preset' => ['nullable', 'string'],
            'replay_start_year' => ['nullable', 'integer'],
            'replay_mode' => ['nullable', 'string'],
        ];
    }
}
