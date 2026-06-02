<?php

namespace App\Jobs\Allocation;

use Exception;
use Throwable;
use Illuminate\Bus\Queueable;
use App\Enums\EngineVersionCode;
use App\Models\PlayerAllocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Models\Subscription\PlayerSubscription;
use App\Services\Optimize\OptimizeEntityService;
use App\Models\Automation\AutomationJobLog;
use App\Models\DarwinPortfolio\Group\DarwinPortfolioGroupOptimizationCache;

class DarwinPortfolioGroupProcessJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(private $playerSubscription)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            DB::beginTransaction();

            $playerId = $this->playerSubscription['player_id'];
            $playerType = $this->playerSubscription['player_type'];
            $optimized = (new OptimizeEntityService())->get([
                'id' => $playerId,
                'type' => $playerType,
                'secret' => config('my-stock-dna.platform_secret'),
            ]);

            DarwinPortfolioGroupOptimizationCache::updateOrCreate([
                'darwin_portfolio_group_id' => $playerId,
            ], [
                'darwin_portfolio_group_id' => $playerId,
                'optimization_cache_key' => $optimized['optimization_id'],
                'latest_run_cache_key' => $optimized['optimization_id'],
            ]);

            $engine = $optimized['engine'] ?? null;
            $configuration = $optimized['darwin_state']['configuration'] ?? null;

            if ($optimized && isset($optimized['current_allocation'])) {
                $currentAllocations = $optimized['current_allocation'] ?? null;
                if ($engine === EngineVersionCode::VERSION_4->value) {
                    $currentAllocations = collect($currentAllocations)->map(function ($allocation) {
                        return [
                            'id' => $allocation['id'],
                            'name' => $allocation['name'],
                            'type' => $allocation['type'],
                            'allocation' => $allocation['allocation'] / 100,
                        ];
                    })->toArray();
                }

                if ($engine === EngineVersionCode::VERSION_5->value) {
                    $currentAllocations = $optimized['current_allocation'][$configuration['risk_level_for_optimization']];
                }

                PlayerAllocation::updateOrCreate(
                    [
                        'player_id' => $playerId,
                        'player_type' => $playerType,
                    ],
                    [
                        'allocation' => $currentAllocations,
                        'updated_at' => now(),
                    ]
                );

                PlayerSubscription::where('player_id', $playerId)->where('player_type', $playerType)->update([
                    'configuration' => $configuration,
                    'meta' => [
                        "optimization_id" => $optimized['optimization_id'],
                        'darwin_portfolio_engine' => (string) $engine,
                        'darwin_portfolio_version' => $optimized['darwin_portfolio']['version'],
                    ]
                ]);
            }
            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        AutomationJobLog::create([
            'name' => 'optimize-darwin-portfolio-group-and-store',
            'error_message' => [
                'message' => $exception->getMessage(),
                'context' => [
                    'player_id' => $this->playerSubscription['player_id'] ?? null,
                    'player_type' => $this->playerSubscription['player_type'] ?? null,
                ],
            ],
        ]);
    }
}

