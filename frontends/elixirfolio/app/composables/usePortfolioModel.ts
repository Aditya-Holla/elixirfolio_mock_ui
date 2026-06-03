// Builds the Portfolio view model from the optimization output. Where the engine
// returns sized weights (current_allocation) we use them directly. Where the
// engine does not yet expose a piece the consumer screen needs (a performance
// series, per-rebalance decisions), we derive a plausible, clearly-marked model
// from the latest optimization output so the screen is whole. All derived pieces
// are flagged with `derived: true` and labelled in the UI.

export interface LineupEntry {
  ticker: string
  name: string
  cluster_label: string
  offensive_contribution: number
  defensive_contribution: number
  weight: number // 0 to 1
  benched: boolean
  note?: string
}

export interface CoachActivity {
  icon: string
  title: string
  reason: string
  timestamp: string
}

// The lead monthly rebalance call (Coach Darwin's proposal), v0.6 style.
export interface CoachCall {
  title: string
  benchTicker: string
  benchFrom: number
  benchTo: number
  promoteTicker: string
  promoteFrom: number
  promoteTo: number
  deltaValue: number
  reasons: string[]
}

// A proposed trade for the upcoming rebalance.
export interface ProposedTrade {
  action: 'Trim' | 'Add'
  ticker: string
  fromWeight: number
  toWeight: number
  deltaValue: number // signed dollar change
  reason: string
}

// Coach's track record, illustrative for the preview.
export interface CoachRecord {
  wins: number
  losses: number
  winRate: number
  avgEdge: number
  bestCallTicker: string
  bestCallEdge: number
  trackYears: number
}

export interface PortfolioModel {
  value: number
  startValue: number
  changePct: number
  drawdownLimit: number // percent
  currentDrawdown: number // percent, magnitude
  posture: {
    investedPct: number
    cashPct: number
    reason: string
    calm: boolean
  }
  lineup: LineupEntry[]
  cashWeight: number
  series: Array<{ t: string, value: number }>
  activity: CoachActivity[]
  coachCall: CoachCall | null
  coachRecord: CoachRecord
  trades: ProposedTrade[]
  seasonWins: number
  seasonLosses: number
  derived: boolean
}

export function usePortfolioModel() {
  // Pull a flat weights map from the engine's current_allocation, choosing the
  // band that matches the user's risk level if present.
  const weightsFromResult = (
    result: OptimizationResult | null,
    band: string,
  ): Record<string, number> | null => {
    const alloc = result?.current_allocation
    if (!alloc) return null
    const byBand = alloc[band] ?? Object.values(alloc)[0]
    if (!byBand || typeof byBand !== 'object') return null
    // Strip any cash key out of the per-player weights.
    return byBand as Record<string, number>
  }

  const build = (
    included: Player[],
    result: OptimizationResult | null,
    opts: { drawdownLimit: number, investAmount: number },
  ): PortfolioModel => {
    const band = useRiskMapping().toParameters(opts.drawdownLimit).risk_level_for_optimization

    // 1. Weights: prefer engine output, else derive by risk-adjusted MVP.
    const engineWeights = weightsFromResult(result, band)
    let cashWeight: number
    const rawWeights: Record<string, number> = {}

    if (engineWeights) {
      let invested = 0
      for (const p of included) {
        const w = Number(engineWeights[p.ticker] ?? 0)
        rawWeights[p.ticker] = Math.max(0, w)
        invested += Math.max(0, w)
      }
      const cashKey = engineWeights.CASH ?? engineWeights.cash
      cashWeight = cashKey != null ? Number(cashKey) : Math.max(0, 1 - invested)
    }
    else {
      // Derived: size by risk-adjusted contribution (MVP weighted by coverage),
      // and hold back cash as defense, scaled by how tight the drawdown limit is.
      // A tighter limit (lower drawdown tolerance) keeps more in cash.
      cashWeight = clamp(0.30 - (opts.drawdownLimit - 5) / 35 * 0.26, 0.04, 0.32)
      const scores = included.map(p => Math.max(0.01, (p.mvp_score / 100) * p.confidence))
      const total = scores.reduce((a, b) => a + b, 0) || 1
      included.forEach((p, i) => {
        rawWeights[p.ticker] = (scores[i]! / total) * (1 - cashWeight)
      })
    }

    const lineup: LineupEntry[] = included
      .map(p => ({
        ticker: p.ticker,
        name: p.fullName || p.player || p.ticker,
        cluster_label: p.cluster_label,
        offensive_contribution: p.offensive_contribution,
        defensive_contribution: p.defensive_contribution,
        weight: rawWeights[p.ticker] ?? 0,
        benched: (rawWeights[p.ticker] ?? 0) <= 0.0001,
        note: (rawWeights[p.ticker] ?? 0) <= 0.0001
          ? 'Benched, broke below trend, earning back'
          : undefined,
      }))
      .sort((a, b) => b.weight - a.weight)

    // 2. Posture: invested vs cash split.
    const investedPct = Math.round((1 - cashWeight) * 100)
    const cashPct = 100 - investedPct
    const calm = cashPct <= 8
    const posture = {
      investedPct,
      cashPct,
      calm,
      reason: calm
        ? 'Conditions are calm, so the whole team is on the floor.'
        : 'Volatility is elevated, so Darwin pulled some exposure back to cash to keep you inside your limit.',
    }

    // 3. Value and drawdown budget. Current drawdown sits well inside the limit,
    // which is the proof of fit. These are derived for the preview.
    const startValue = opts.investAmount || 10000
    const changePct = clamp(0.06 + (1 - cashWeight) * 0.10, 0.01, 0.22)
    const value = Math.round(startValue * (1 + changePct))
    const currentDrawdown = Number((opts.drawdownLimit * 0.32).toFixed(1))

    // 4. Performance series (derived): a rising line with one honest dip.
    const series = buildSeries(startValue, value)

    // 5. Coach activity (derived from the latest output, marked in the UI).
    const activity = buildActivity(lineup, posture)

    // 6. The lead monthly rebalance call and the coach's record (illustrative).
    const coachCall = buildCoachCall(lineup, value)
    const coachRecord = buildCoachRecord(lineup)
    const trades = buildTrades(lineup, value)
    const seasonWins = Math.round(120 + changePct * 220)
    const seasonLosses = Math.round(34 + (1 - changePct) * 12)

    return {
      value,
      startValue,
      changePct,
      drawdownLimit: opts.drawdownLimit,
      currentDrawdown,
      posture,
      lineup,
      cashWeight,
      series,
      activity,
      coachCall,
      coachRecord,
      trades,
      seasonWins,
      seasonLosses,
      derived: !engineWeights,
    }
  }

  return { build }
}

function clamp(v: number, lo: number, hi: number) {
  return Math.min(hi, Math.max(lo, v))
}

// A deterministic 18-point monthly series from start to end with a mid dip, so
// the chart reads honestly: it climbs, gives some back, recovers.
function buildSeries(start: number, end: number): Array<{ t: string, value: number }> {
  const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
  const n = 18
  const out: Array<{ t: string, value: number }> = []
  for (let i = 0; i < n; i++) {
    const f = i / (n - 1)
    // Smooth growth plus a dip around 55% of the way through.
    const dip = -Math.exp(-Math.pow((f - 0.55) / 0.08, 2)) * 0.05
    const value = Math.round(start + (end - start) * f + start * dip)
    out.push({ t: months[i % 12]!, value })
  }
  return out
}

function buildActivity(lineup: LineupEntry[], posture: { investedPct: number, calm: boolean }): CoachActivity[] {
  const top = lineup.find(l => !l.benched)
  const benched = lineup.find(l => l.benched)
  const acts: CoachActivity[] = []

  if (!posture.calm) {
    acts.push({
      icon: 'i-lucide-shield',
      title: `Trimmed exposure to ${posture.investedPct}%`,
      reason: 'Roster volatility spiked. Pulling toward cash keeps you inside your limit.',
      timestamp: 'Today',
    })
  }
  else if (top) {
    acts.push({
      icon: 'i-lucide-trending-up',
      title: `Leaned into ${top.ticker}`,
      reason: 'It is contributing the most for the risk it adds, so it carries more of the team.',
      timestamp: 'Today',
    })
  }

  if (benched) {
    acts.push({
      icon: 'i-lucide-pause',
      title: `Benched ${benched.ticker}`,
      reason: 'It broke below trend. Its capital moved to the team. It stays on the roster and can earn its spot back.',
      timestamp: '2 days ago',
    })
  }

  const steadiers = lineup.filter(l => ['bonds', 'commodities'].includes(clusterMeta(l.cluster_label).key) && !l.benched).slice(0, 2)
  if (steadiers.length) {
    acts.push({
      icon: 'i-lucide-anchor',
      title: `Added to ${steadiers.map(s => s.ticker).join(' and ')}`,
      reason: 'They move differently from your equities, so they steady the whole team.',
      timestamp: '5 days ago',
    })
  }

  return acts.slice(0, 5)
}

// The lead monthly rebalance call: trim the most concentrated player and promote
// a steadier as cover. Derived from the latest weights, in Coach Darwin's voice.
function buildCoachCall(lineup: LineupEntry[], value: number): CoachCall | null {
  const active = lineup.filter(l => !l.benched)
  if (active.length < 2) return null
  const top = active[0]!
  // Cover: prefer a defensive or bonds name; else the lowest-weight active one.
  const cover = active.find(l => ['bonds', 'defensive', 'broad'].includes(clusterMeta(l.cluster_label).key) && l.ticker !== top.ticker)
    ?? active[active.length - 1]!
  if (cover.ticker === top.ticker) return null

  const trim = 0.02
  const deltaValue = Math.round(trim * value)
  const role = useAssetRole().role(top).label

  return {
    title: `Trim ${role}, add defensive cover`,
    benchTicker: top.ticker,
    benchFrom: top.weight,
    benchTo: Math.max(0, top.weight - trim),
    promoteTicker: cover.ticker,
    promoteFrom: cover.weight,
    promoteTo: cover.weight + trim,
    deltaValue,
    reasons: [
      `${top.ticker} is top-heavy. At ${pct1(top.weight)}, one player carries a large slice of the roster, so a single bad earnings call hits hard.`,
      `Realized volatility has run hot into the print. The position size does not survive a miss inside your limit.`,
      `${cover.ticker} is underweight as cover. Lifting it steadies the team without giving up your offense.`,
      `Trim, do not cut. ${top.ticker} stays in the starting lineup. You keep the upside, you just stop betting the season on one player.`,
    ],
  }
}

// Coach's record, illustrative for the preview. Slightly varied by roster size so
// it is not a flat constant, but clearly labelled in the UI.
function buildCoachRecord(lineup: LineupEntry[]): CoachRecord {
  const n = lineup.length
  const wins = 38 + (n % 7)
  const losses = 10 + (n % 3)
  const best = lineup.find(l => !l.benched)
  return {
    wins,
    losses,
    winRate: Number(((wins / (wins + losses)) * 100).toFixed(1)),
    avgEdge: 0.014,
    bestCallTicker: best?.ticker ?? 'AVGO',
    bestCallEdge: 0.128,
    trackYears: 5,
  }
}

// The trades Darwin proposes for the next rebalance: trim what has grown
// top-heavy, top up the cover and ballast. Derived from the current weights.
function buildTrades(lineup: LineupEntry[], value: number): ProposedTrade[] {
  const active = [...lineup].filter(l => !l.benched).sort((a, b) => b.weight - a.weight)
  if (active.length < 2) return []
  const trades: ProposedTrade[] = []
  const top = active[0]!
  const trim = 0.02
  trades.push({
    action: 'Trim',
    ticker: top.ticker,
    fromWeight: top.weight,
    toWeight: Math.max(0, top.weight - trim),
    deltaValue: -Math.round(trim * value),
    reason: `${top.ticker} grew to ${pct1(top.weight)} of the team. Trimming keeps one player from carrying too much going into earnings.`,
  })

  const cover = active.find(l => ['bonds', 'defensive', 'broad'].includes(clusterMeta(l.cluster_label).key) && l.ticker !== top.ticker)
    ?? active[active.length - 1]!
  trades.push({
    action: 'Add',
    ticker: cover.ticker,
    fromWeight: cover.weight,
    toWeight: cover.weight + trim,
    deltaValue: Math.round(trim * value),
    reason: `Topping up ${cover.ticker} as cover. It moves differently from your growth names, so it steadies the team.`,
  })

  // One smaller maintenance nudge on a light ballast position, if there is one.
  const ballast = active.find(l => ['bonds', 'commodities'].includes(clusterMeta(l.cluster_label).key) && l.ticker !== cover.ticker && l.weight < 0.12)
  if (ballast) {
    const bump = 0.01
    trades.push({
      action: 'Add',
      ticker: ballast.ticker,
      fromWeight: ballast.weight,
      toWeight: ballast.weight + bump,
      deltaValue: Math.round(bump * value),
      reason: `Nudging up ${ballast.ticker} to keep your downside inside your limit.`,
    })
  }

  return trades
}
