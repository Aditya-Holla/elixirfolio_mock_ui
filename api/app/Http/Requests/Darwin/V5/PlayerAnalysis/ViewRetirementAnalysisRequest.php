<?php

namespace App\Http\Requests\Darwin\V5\PlayerAnalysis;

use Illuminate\Foundation\Http\FormRequest;

class ViewRetirementAnalysisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'player_id'          => ['required'],
            'player_type'        => ['required', 'string'],
            'initial_investment' => ['required', 'numeric'],
            'annual_contribution'=> ['required', 'numeric'],
            'years'              => ['required', 'integer'],
            'account_type'       => ['required', 'string'],
            'withdrawal_amount'  => ['required', 'numeric'],
            'inflation_rate'     => ['required', 'numeric'],
            'management_fee'     => ['required', 'numeric'],
            'return_penalty'     => ['nullable', 'numeric'],
            'replay_preset'      => ['nullable', 'string'],
            'replay_start_year'  => ['nullable', 'integer'],
            'replay_mode'        => ['nullable', 'string'],
        ];
    }
}
