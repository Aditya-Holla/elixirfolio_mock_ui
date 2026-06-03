// Data for the player detail (asset) page. Combines the real analytics (role,
// MVP, CAGR) and the live team weight with deterministic, clearly-illustrative
// stubs for the things the engine does not surface here (price, fundamentals,
// cost basis, dates). Swap the stubbed pieces for live quote/fundamentals feeds.

export interface AssetFundamentals {
  marketCap: string
  pe: number
  revenue: string
  eps: number
  beta: number
  nextEarnings: string
}

export interface AssetDetail {
  player: Player
  roleLabel: string
  roleKey: string
  price: number
  dayChangePct: number
  dayChangeDollar: number
  rating: string
  stars: number
  rank: number
  rankOf: number
  inLineupSince: string
  daysOnRoster: number
  shares: number
  avgCostBasis: number
  currentValue: number
  pctOfTeam: number
  lifetimeReturn: number
  lifetimeGain: number
  onTeam: boolean
  fundamentals: AssetFundamentals
  scoutingNote: string
  series: Array<{ t: string, value: number }>
}

function seeded(ticker: string, salt: number): number {
  let h = 2166136261 ^ salt
  for (let i = 0; i < ticker.length; i++) {
    h ^= ticker.charCodeAt(i)
    h = Math.imul(h, 16777619)
  }
  h ^= h << 13
  h ^= h >>> 17
  h ^= h << 5
  return ((h >>> 0) % 100000) / 100000
}

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
// Reference "today" for the preview (see app currentDate).
const TODAY = new Date(2026, 5, 3)

function fmtDate(d: Date): string {
  return `${MONTHS[d.getMonth()]} ${d.getDate()}, ${d.getFullYear()}`
}

function fmtBig(n: number): string {
  if (n >= 1e12) return `$${(n / 1e12).toFixed(2)}T`
  if (n >= 1e9) return `$${(n / 1e9).toFixed(1)}B`
  return `$${(n / 1e6).toFixed(0)}M`
}

export function useAssetDetail() {
  const roster = useRosterStore()
  const portfolio = usePortfolioStore()
  const inspo = useInspo()
  const universe = useTickerUniverse()

  const build = (ticker: string): AssetDetail | null => {
    const t = ticker.toUpperCase()
    const player = roster.players.find(p => p.ticker === t)
      // Fall back to a freshly modeled player so the page works even if the asset
      // is not in the current pool (e.g., a deep link).
      ?? useMockAnalytics().buildPlayer(t, universe.nameFor(t))
    if (!player) return null

    const role = useAssetRole().role(player)
    const price = inspo.mockPrice(t)
    const dayChangePct = inspo.mockDayChange(t)

    const lineup = portfolio.model?.lineup.find(l => l.ticker === t)
    const weight = lineup?.weight ?? 0
    const totalValue = portfolio.model?.value ?? (player.mvp_score * 200)
    const currentValue = weight > 0 ? Math.round(weight * totalValue) : Math.round(price * (4 + seeded(t, 30) * 20))
    const shares = Math.max(1, Math.round(currentValue / price))
    const lifetimeReturn = player.cagr
    const avgCostBasis = price / (1 + lifetimeReturn)
    const lifetimeGain = Math.round(currentValue - shares * avgCostBasis)

    const daysOnRoster = 40 + Math.round(seeded(t, 31) * 260)
    const since = new Date(TODAY.getTime() - daysOnRoster * 86400000)
    const nextEarn = new Date(TODAY.getTime() + (18 + Math.round(seeded(t, 32) * 70)) * 86400000)

    const stars = Math.max(1, Math.min(5, Math.round(player.mvp_score / 20)))
    const rank = 1 + Math.round(seeded(t, 33) * 9)
    const rankOf = 40 + Math.round(seeded(t, 34) * 60)

    const fundamentals: AssetFundamentals = {
      marketCap: fmtBig((20 + seeded(t, 40) * 2800) * 1e9),
      pe: Number((8 + seeded(t, 41) * 58).toFixed(1)),
      revenue: fmtBig((4 + seeded(t, 42) * 380) * 1e9),
      eps: Number((0.5 + seeded(t, 43) * 18).toFixed(2)),
      beta: Number((0.4 + seeded(t, 44) * 1.5).toFixed(2)),
      nextEarnings: fmtDate(nextEarn),
    }

    return {
      player,
      roleLabel: role.label,
      roleKey: role.key,
      price,
      dayChangePct,
      dayChangeDollar: Number((price * dayChangePct).toFixed(2)),
      rating: inspo.ratingLetter(player.mvp_score),
      stars,
      rank,
      rankOf,
      inLineupSince: fmtDate(since),
      daysOnRoster,
      shares,
      avgCostBasis: Number(avgCostBasis.toFixed(2)),
      currentValue,
      pctOfTeam: weight,
      lifetimeReturn,
      lifetimeGain,
      onTeam: !!player.onTeam,
      fundamentals,
      scoutingNote: scoutingNote(player, role.key, weight),
      series: buildSeries(price, player.cagr, t),
    }
  }

  return { build }
}

// A daily price path (about a year), deterministic, trending with the asset's
// long-run return plus noise. Sliced by the page's timeframe control.
function buildSeries(price: number, cagr: number, ticker: string): Array<{ t: string, value: number }> {
  const n = 252
  const start = price / (1 + cagr)
  const out: Array<{ t: string, value: number }> = []
  for (let i = 0; i < n; i++) {
    const f = i / (n - 1)
    const trend = start + (price - start) * f
    const noise = (seeded(ticker, 100 + i) - 0.5) * price * 0.03
    const monthIdx = Math.floor((i / n) * 12)
    out.push({ t: MONTHS[monthIdx] ?? '', value: Number((trend + noise).toFixed(2)) })
  }
  out[out.length - 1]!.value = price
  return out
}

function scoutingNote(player: Player, roleKey: string, weight: number): string {
  const t = player.ticker
  const pct = `${(weight * 100).toFixed(1)}%`
  const heavy = weight >= 0.2
  switch (roleKey) {
    case 'GS':
      return heavy
        ? `Franchise player. Carries the offense and has earned every percentage point of this position. But at ${pct} of your roster, ${t} is now your single biggest risk going into earnings. I am watching for a trim if volatility stays elevated, not because the call has changed, but because the bet size has.`
        : `A growth engine. ${t} is here to push returns, and it has been pulling its weight. I am happy to let it run while it stays in trend, and I will trim into strength if it gets top-heavy.`
    case 'IA':
      return `An anchor. ${t} holds the line and tends to keep paying while you wait. It will not win the season on its own, but it steadies everything around it. I am comfortable holding this through the noise.`
    case 'DP':
      return `Pure cushion. ${t} tends to hold up, sometimes even rise, when your growth names fall. It is the player I am glad to have on a bad day, and it is doing exactly that job right now.`
    default:
      return `A two-way player. ${t} contributes on both ends, which makes it easy to build around. No changes warranted: it is sized about right for what it brings.`
  }
}
