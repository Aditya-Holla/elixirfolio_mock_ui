// The bridge to the real Darwin v5 engine. The consumer app never reimplements
// Darwin or the clustering math: it calls the existing endpoints and renders the
// result. Two endpoints are involved:
//
//   POST /optimize/darwin-v5                 -> runs an optimization, returns an
//                                               optimization_id plus sized result
//   POST /optimize/darwin-v5/player-analysis -> per-player analytics + the court
//                                               quadrant, keyed by optimization_id
//
// Because player-analysis needs an optimization_id, the court is powered by a
// background optimization run whenever the roster changes. The final
// "Coach my team" handoff is the same call, bounded by the user's drawdown limit.
//
// Every parameter the engine sees for risk comes from the user's drawdown limit
// via the risk profile store (see useRiskMapping). The user never sets raw
// optimizer parameters.
//
// If any call fails (no API session, local preview), we fall back to deterministic
// mock analytics so the experience stays demonstrable. The source is reported so
// the UI can be honest about it.

export type AnalysisSource = 'engine' | 'mock'

export interface OptimizationResult {
  optimization_id: string | null
  // current_allocation: sized weights per risk level, keyed by band.
  current_allocation?: Record<string, Record<string, number>>
  portfolio_metrics?: Record<string, unknown>
  warnings?: unknown
  raw?: unknown
}

export interface AnalyzeOutcome {
  bundle: AnalyticsBundle
  result: OptimizationResult
  source: AnalysisSource
}

export function useDarwinEngine() {
  const riskProfile = useRiskProfileStore()
  const mock = useMockAnalytics()

  // Build the optimization request body. Players are the included roster tickers.
  const buildOptimizationBody = (tickers: RosterTicker[]) => {
    const params = riskProfile.riskParameters
    return {
      configuration: {
        risk_levels: params.risk_levels,
        risk_level_for_optimization: params.risk_level_for_optimization,
        target_portfolio_volatility: params.target_portfolio_volatility,
        start_date: '2007-01-01',
        optimization_type: 'MRPO',
        benchmark: 'SPY',
        sampling_frequency: 'M',
        // The user's chosen rebalance cadence flows into every optimization.
        rebalancing_frequency: riskProfile.rebalanceFrequency,
        leverage: 1,
        max_number_of_players: Math.max(1, tickers.length),
        risk_free_rate: 0.01,
        leverage_cost: 0.05,
      },
      players: tickers.map(t => ({
        id: t.ticker,
        name: t.ticker,
        type: 'ticker',
        min: 0,
        max: 1,
      })),
      assets: [],
      exchange: 'US',
      // Signals the engine to return consumer-shaped allocations (see
      // OptimizeV5Controller: request_originated_from === 'elixirfolio').
      request_originated_from: 'elixirfolio',
    }
  }

  // Runs an optimization and returns its id plus the raw result, or null on error.
  const runOptimization = async (tickers: RosterTicker[]): Promise<OptimizationResult | null> => {
    try {
      await useCsrfCookie()
      const { data, error } = await usePost('/optimize/darwin-v5', buildOptimizationBody(tickers))
      if (error || !data?.data) return null
      const payload = data.data
      return {
        optimization_id: payload.optimization_id ?? null,
        current_allocation: payload.current_allocation,
        portfolio_metrics: payload.portfolio_metrics,
        warnings: payload.warnings,
        raw: payload,
      }
    }
    catch {
      return null
    }
  }

  // Fetches the player analytics bundle for an optimization.
  const fetchPlayerAnalysis = async (
    optimizationId: string,
    period: number | null = null,
  ): Promise<AnalyticsBundle | null> => {
    try {
      const { data, error } = await usePost('/optimize/darwin-v5/player-analysis', {
        optimization_id: optimizationId,
        analysis_type: 'player_contribution',
        period,
      })
      const bundle = data?.data?.analytics_data ?? null
      if (error || !bundle?.players) return null
      return bundle as AnalyticsBundle
    }
    catch {
      return null
    }
  }

  // The full flow used by the Build screen: optimize, then analyze. Falls back to
  // mock analytics if the engine is unreachable.
  const analyzeRoster = async (
    tickers: RosterTicker[],
    period: number | null = null,
  ): Promise<AnalyzeOutcome> => {
    if (!tickers.length) {
      return {
        bundle: { players: [], quadrant: { points: [] } },
        result: { optimization_id: null },
        source: 'engine',
      }
    }

    const result = await runOptimization(tickers)
    if (result?.optimization_id) {
      const bundle = await fetchPlayerAnalysis(result.optimization_id, period)
      if (bundle) {
        return { bundle, result, source: 'engine' }
      }
    }

    // Fallback: deterministic mock analytics.
    return {
      bundle: mock.buildBundle(tickers),
      result: { optimization_id: null },
      source: 'mock',
    }
  }

  return { analyzeRoster, runOptimization, fetchPlayerAnalysis, buildOptimizationBody }
}
