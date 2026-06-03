// Deterministic mock analytics. This is a clearly scoped development fallback:
// when the live Darwin engine is not reachable (no API session, local preview),
// the court still plots believable players so the product is demonstrable. Every
// value is derived deterministically from the ticker so scores stay stable as
// the roster changes. Swap nothing in production: useDarwinEngine prefers the
// real engine and only falls back to this when a call fails.

interface ClusterProfile {
  off: number
  def: number
}

// Centers for offensive and defensive contribution per cluster letter.
const PROFILES: Record<string, ClusterProfile> = {
  A: { off: 0.74, def: 0.30 }, // growth
  B: { off: 0.58, def: 0.56 }, // broad market
  C: { off: 0.42, def: 0.67 }, // defensive
  D: { off: 0.18, def: 0.82 }, // bonds
  E: { off: 0.46, def: 0.58 }, // commodities
  F: { off: 0.55, def: 0.46 }, // international
}

// A small deterministic pseudo-random in [0,1) seeded by a string and salt.
function seeded(ticker: string, salt: number): number {
  let h = 2166136261 ^ salt
  for (let i = 0; i < ticker.length; i++) {
    h ^= ticker.charCodeAt(i)
    h = Math.imul(h, 16777619)
  }
  // xorshift to spread the bits
  h ^= h << 13
  h ^= h >>> 17
  h ^= h << 5
  return ((h >>> 0) % 100000) / 100000
}

const clamp = (v: number, lo: number, hi: number) => Math.min(hi, Math.max(lo, v))

export function useMockAnalytics() {
  const { lookup } = useTickerUniverse()

  const buildPlayer = (ticker: string, name: string): Player => {
    const asset = lookup(ticker)
    const clusterLetter = asset?.cluster ?? 'A'
    const profile = PROFILES[clusterLetter] ?? PROFILES.A!

    const offensive = clamp(profile.off + (seeded(ticker, 1) - 0.5) * 0.24, 0.04, 0.96)
    const defensive = clamp(profile.def + (seeded(ticker, 2) - 0.5) * 0.24, 0.04, 0.96)

    // Two-way players (strong on both axes) earn the highest MVP scores.
    const twoWay = (offensive + defensive) / 2
    const mvp = clamp(Math.round(twoWay * 100 + (seeded(ticker, 3) - 0.35) * 26), 22, 94)

    const vol = clamp(0.10 + offensive * 0.22 - defensive * 0.06 + (seeded(ticker, 4) - 0.5) * 0.04, 0.04, 0.42)
    const cagr = clamp(0.04 + offensive * 0.16 + (seeded(ticker, 5) - 0.5) * 0.08, -0.04, 0.30)
    const maxDd = clamp(vol * 1.9 + (seeded(ticker, 6) - 0.5) * 0.06, 0.05, 0.65)
    const sharpe = clamp((cagr - 0.01) / vol, -0.3, 2.6)
    const mar = clamp(cagr / maxDd, -0.4, 2.2)
    // Coverage: most assets are fully covered, a few have thinner history.
    const partial = seeded(ticker, 7) > 0.82
    const confidence = partial ? clamp(0.55 + seeded(ticker, 8) * 0.3, 0.4, 0.9) : 1

    return {
      ticker,
      player: name,
      fullName: name,
      cluster_label: clusterLetter,
      mvp_score: mvp,
      offensive_contribution: Number(offensive.toFixed(3)),
      defensive_contribution: Number(defensive.toFixed(3)),
      cagr: Number(cagr.toFixed(4)),
      annualized_volatility: Number(vol.toFixed(4)),
      sharpe_ratio: Number(sharpe.toFixed(2)),
      max_drawdown: Number(maxDd.toFixed(4)),
      mar_ratio: Number(mar.toFixed(2)),
      confidence: Number(confidence.toFixed(2)),
      partial_history: partial,
      is_foundation: false,
    }
  }

  const buildBundle = (tickers: RosterTicker[]): AnalyticsBundle => {
    const players = tickers.map(t => buildPlayer(t.ticker, t.name))
    return {
      players,
      quadrant: {
        points: players.map(p => ({
          ticker: p.ticker,
          cluster_label: p.cluster_label,
          x: p.defensive_contribution,
          y: p.offensive_contribution,
          mvp_score: p.mvp_score,
          partial_history: p.partial_history,
        })),
      },
    }
  }

  return { buildBundle, buildPlayer }
}
