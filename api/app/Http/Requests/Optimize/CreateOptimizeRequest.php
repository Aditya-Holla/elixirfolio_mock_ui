<?php

namespace App\Http\Requests\Optimize;

use Illuminate\Foundation\Http\FormRequest;

class CreateOptimizeRequest extends FormRequest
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
            'configuration.resample_frequency' => ['required', 'string'],
            'configuration.max_number_of_players' => ['required', 'integer'],
            'configuration.lookback_period' => ['required', 'integer'],
            'configuration.risk_control_periods' => ['required', 'integer'],
            'configuration.target_volatility' => ['required', 'integer'],
            'configuration.sharpe_threshold' => ['required', 'numeric'],
            'configuration.leverage' => ['required', 'numeric'],
            'configuration.optimization_type' => ['required', 'string'],
            'configuration.start_date' => ['required', 'string'],
            'configuration.chaos_monkey_percentage' => ['required', 'integer'],
            'configuration.how_often_to_optimize' => ['required', 'string'],
            'configuration.lifetime_risk_control' => ['required', 'boolean'],
            'configuration.trend_risk_control' => ['required', 'boolean'],
            'configuration.seasonality_risk_control' => ['required', 'numeric'],
            'configuration.trend_risk_mechanism' => ['required', 'string'],
            'configuration.risk_map' => ['required', 'string'],
            'configuration.hmm_map' => ['required', 'string'],
            'configuration.asset_volatility_control' => ['required', 'boolean'],
            'configuration.portfolio_volatility_control' => ['required', 'boolean'],
            'configuration.risk_control_setting' => ['required', 'numeric'],
            'configuration.asset_diversification_control' => ['required', 'string'],

            'players' => ['required', 'array'],
            'players.*.min' => ['required', 'numeric', 'min:0'],
            'players.*.max' => ['required', 'numeric', 'min:0'],
            'players.*.id' => ['required'],
            'players.*.name' => ['required', 'string'],
            'players.*.type' => ['required', 'string'],
            'players.*.label' => ['nullable', 'string'],

            'assets.*.min' => ['required', 'numeric', 'min:0'],
            'assets.*.max' => ['required', 'numeric', 'min:0'],
            'assets.*.id' => ['required'],
            'assets.*.name' => ['required', 'string'],
            'assets.*.type' => ['required', 'string'],
            'assets.*.label' => ['nullable', 'string'],
        ];
    }
}
