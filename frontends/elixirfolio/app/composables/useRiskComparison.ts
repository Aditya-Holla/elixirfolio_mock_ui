// Backtest comparison of the risk profiles against the market. Powers the Risk
// profile tab: how Conservative through Aggressive Growth would each have done,
// next to SPY. Figures are illustrative (the live engine would supply real ones),
// but they are internally consistent: more risk buys more return and a deeper,
// slower-to-recover drawdown.

import { RISK_PROFILES } from '~/stores/riskProfile'

export interface ProfileStats {
  cagr: number
  std: number
  peakDD: number // magnitude, decimal
  recoveryMonths: number
  sharpe: number
  mar: number
}

export interface ComparisonRow {
  key: string
  label: string
  color: string
  isBenchmark?: boolean
  stats: ProfileStats
  values: number[] // growth of $100, monthly
}

// Full-history annualized stats per profile and for the benchmark.
const STATS: Record<string, ProfileStats> = {
  conservative: { cagr: 0.0931, std: 0.0591, peakDD: 0.0577, recoveryMonths: 17, sharpe: 1.57, mar: 1.61 },
  balanced: { cagr: 0.1231, std: 0.0873, peakDD: 0.1110, recoveryMonths: 19, sharpe: 1.41, mar: 1.11 },
  growth: { cagr: 0.1331, std: 0.0971, peakDD: 0.1190, recoveryMonths: 19, sharpe: 1.37, mar: 1.12 },
  aggressive: { cagr: 0.1473, std: 0.1208, peakDD: 0.1628, recoveryMonths: 21, sharpe: 1.22, mar: 0.90 },
}

const SPY: ProfileStats = { cagr: 0.1095, std: 0.1490, peakDD: 0.5078, recoveryMonths: 53, sharpe: 0.73, mar: 0.22 }

const PROFILE_COLORS: Record<string, string> = {
  conservative: '#3f7fb0',
  balanced: '#5ca8a8',
  growth: '#4f9d5a',
  aggressive: '#2f6f3a',
}

const START_YEAR = 2007
const MONTHS = 19 * 12 // through 2026

export const PERIOD_OPTIONS = [
  { value: 1, label: '1Y' },
  { value: 2, label: '2Y' },
  { value: 3, label: '3Y' },
  { value: 5, label: '5Y' },
  { value: 0, label: 'MAX' },
]

// Deterministic growth-of-$100 path: compound at the CAGR, with drawdown dips at
// the 2008 and 2020 crashes scaled by the profile's peak drawdown.
function buildSeries(cagr: number, peakDD: number, n = MONTHS): number[] {
  const out: number[] = []
  for (let i = 0; i < n; i++) {
    const years = i / 12
    const base = 100 * Math.pow(1 + cagr, years)
    const crash08 = peakDD * Math.exp(-Math.pow((i - 20) / 6, 2))
    const crash20 = peakDD * Math.exp(-Math.pow((i - 159) / 4, 2))
    const dd = Math.max(crash08, crash20)
    out.push(Number((base * (1 - dd)).toFixed(2)))
  }
  return out
}

function clamp(v: number, lo: number, hi: number) {
  return Math.min(hi, Math.max(lo, v))
}

export function useRiskComparison() {
  const mock = useMockAnalytics()

  // Build the comparison for a given period (years; 0 = MAX) and optional extra
  // tickers to compare against.
  const build = (periodYears: number, compareTickers: string[] = []): ComparisonRow[] => {
    const rows: ComparisonRow[] = []

    for (const p of RISK_PROFILES) {
      const s = STATS[p.key]!
      rows.push({ key: p.key, label: p.label, color: PROFILE_COLORS[p.key]!, stats: s, values: buildSeries(s.cagr, s.peakDD) })
    }
    rows.push({ key: 'spy', label: 'SPY', color: '#0d1b2a', isBenchmark: true, stats: SPY, values: buildSeries(SPY.cagr, SPY.peakDD) })

    // Compare tickers: derive annualized stats from the mock player model.
    const palette = ['#b3923f', '#c0688f', '#6b6fc4', '#c06a3e']
    compareTickers.forEach((t, i) => {
      const pl = mock.buildPlayer(t.toUpperCase(), t.toUpperCase())
      const s: ProfileStats = {
        cagr: pl.cagr,
        std: pl.annualized_volatility,
        peakDD: pl.max_drawdown,
        recoveryMonths: Math.round(12 + pl.max_drawdown * 80),
        sharpe: pl.sharpe_ratio,
        mar: pl.mar_ratio,
      }
      rows.push({ key: `cmp-${t}`, label: t.toUpperCase(), color: palette[i % palette.length]!, isBenchmark: true, stats: s, values: buildSeries(s.cagr, s.peakDD) })
    })

    // Slice to the selected period and rebase to $100. Recompute CAGR and peak
    // drawdown from the sliced window so the period selector actually changes the
    // numbers; keep the annualized risk ratios from the canonical stats.
    const sliceMonths = periodYears > 0 ? periodYears * 12 : MONTHS
    return rows.map((row) => {
      const full = row.values
      const sliced = full.slice(Math.max(0, full.length - sliceMonths))
      const base = sliced[0] || 100
      const values = sliced.map(v => Number(((v / base) * 100).toFixed(2)))
      const years = values.length / 12
      const periodCagr = Math.pow(values[values.length - 1]! / 100, 1 / Math.max(0.25, years)) - 1
      // peak drawdown within the window
      let peak = values[0]!
      let maxDD = 0
      for (const v of values) {
        peak = Math.max(peak, v)
        maxDD = Math.max(maxDD, (peak - v) / peak)
      }
      return {
        ...row,
        values,
        stats: {
          ...row.stats,
          cagr: clamp(periodCagr, -0.5, 0.6),
          peakDD: maxDD,
        },
      }
    })
  }

  const startYear = START_YEAR
  return { build, startYear }
}
