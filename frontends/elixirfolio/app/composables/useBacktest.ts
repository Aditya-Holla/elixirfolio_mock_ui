// A quick backtest estimate the user can run before locking the team in. Where
// the live engine is connected, a real backtest would come from it. Here we
// derive a portfolio-weighted estimate from each player's own history-based
// stats (CAGR, volatility, drawdown), with a diversification benefit for holding
// names that move differently. Clearly labelled as an estimate in the UI.

export interface BacktestResult {
  years: number
  cagr: number
  volatility: number
  maxDrawdown: number
  sharpe: number
  finalMultiple: number
  withinLimit: boolean
  benchmarkCagr: number
  benchmarkMaxDrawdown: number
  derived: boolean
}

const RISK_FREE = 0.02
const BENCH_CAGR = 0.105
const BENCH_MAXDD = 0.34

function clamp(v: number, lo: number, hi: number) {
  return Math.min(hi, Math.max(lo, v))
}

export function useBacktest() {
  const run = (included: Player[], drawdownLimit: number, years = 10): BacktestResult | null => {
    if (!included.length) return null
    const horizon = Math.max(1, years)

    // Weight by risk-adjusted contribution (MVP weighted by coverage), holding
    // back cash scaled to how tight the drawdown limit is. Mirrors the sizing in
    // usePortfolioModel so the backtest matches what Darwin would run.
    const cashWeight = clamp(0.30 - (drawdownLimit - 5) / 35 * 0.26, 0.04, 0.32)
    const scores = included.map(p => Math.max(0.01, (p.mvp_score / 100) * p.confidence))
    const total = scores.reduce((a, b) => a + b, 0) || 1
    const weights = scores.map(s => (s / total) * (1 - cashWeight))

    // Weighted return; cash earns the risk-free rate.
    const cagr = included.reduce((acc, p, i) => acc + weights[i]! * p.cagr, 0) + cashWeight * RISK_FREE

    // Weighted volatility, reduced by a diversification benefit that grows with
    // the number of distinct movement clusters on the team.
    const weightedVol = included.reduce((acc, p, i) => acc + weights[i]! * p.annualized_volatility, 0)
    const clusters = new Set(included.map(p => clusterMeta(p.cluster_label).key)).size
    const divFactor = clamp(1 - 0.07 * (clusters - 1), 0.6, 1)
    const volatility = clamp(weightedVol * divFactor, 0.02, 0.5)

    const maxDrawdown = clamp(volatility * 1.9, 0.03, 0.7)
    const sharpe = clamp((cagr - RISK_FREE) / volatility, -0.5, 3)
    const finalMultiple = Math.pow(1 + cagr, horizon)

    return {
      years: horizon,
      cagr,
      volatility,
      maxDrawdown,
      sharpe,
      finalMultiple,
      withinLimit: maxDrawdown * 100 <= drawdownLimit + 1,
      benchmarkCagr: BENCH_CAGR,
      benchmarkMaxDrawdown: BENCH_MAXDD,
      derived: true,
    }
  }

  return { run }
}
