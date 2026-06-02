<?php

namespace App\Services\Darwin\V5\Optimize;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class PlayerAnalysisV5Service
{
    public function get($playerAnalysisConfiguration)
    {
        $optimized_data = Cache::get($playerAnalysisConfiguration['optimizationId']);

        $response = Http::timeout(600)
            ->baseUrl(config('my-stock-dna.optimize.darwin_5_base_url'))
            ->connectTimeout(120)
            ->withHeader('REFERER', config('my-stock-dna.optimize.optimize_referer'))
            ->acceptJson()
            ->post('/player-analysis', [
                'configuration' => $optimized_data['darwin_state']['configuration'],
                'analysis_type' => $playerAnalysisConfiguration['analysisType'],
                'period' => $playerAnalysisConfiguration['period'],
                'period_type' => $playerAnalysisConfiguration['period_type'],
                'chart_type' => $playerAnalysisConfiguration['chartType'],
                'sampling_frequency' => $playerAnalysisConfiguration['samplingFrequency'],
                'result_url' => $optimized_data['result_url'],
                'risk_level' => $playerAnalysisConfiguration['riskLevel'],
                'risk_levels' => $playerAnalysisConfiguration['riskLevels'],
                'indicators' => $playerAnalysisConfiguration['indicators'],
                'include_players' => $playerAnalysisConfiguration['include_players'],
                'initial_investment' => $playerAnalysisConfiguration['initialInvestment'],
                'annual_contribution' => $playerAnalysisConfiguration['annualContribution'],
                'years' => $playerAnalysisConfiguration['years'],
                'account_type' => $playerAnalysisConfiguration['accountType'],
                'withdrawal_amount' => $playerAnalysisConfiguration['withdrawalAmount'],
                'inflation_rate' => $playerAnalysisConfiguration['inflationRate'],
                'management_fee' => $playerAnalysisConfiguration['managementFee'],
                'replay_preset' => $playerAnalysisConfiguration['replayPreset'],
                'replay_start_year' => $playerAnalysisConfiguration['replayStartYear'],
                'replay_mode' => $playerAnalysisConfiguration['replayMode'],
            ]);

        if (!$response->ok()) {
            ray($response->body());
            throw new Exception($response->body());
        }

        return $response->json();
    }
}
