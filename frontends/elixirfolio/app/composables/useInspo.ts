// Display helpers for the Inspo Board: a letter rating from the MVP score, a
// deterministic mock price and day change, a mini sparkline series, the theme a
// ticker belongs to, and how long it has been tracked. The price/change/tracking
// figures are cosmetic stubs (deterministic per ticker); the rating derives from
// the real MVP score.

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

export function useInspo() {
  const themes = useThemes()

  // Reverse map: ticker -> first theme that lists it.
  const themeOf = (ticker: string): { key: string, name: string } => {
    const t = ticker.toUpperCase()
    for (const theme of themes.list()) {
      if (theme.assets.some(a => a.ticker.toUpperCase() === t)) {
        return { key: theme.key, name: theme.name }
      }
    }
    return { key: 'recently', name: 'Recently added' }
  }

  const ratingLetter = (mvp: number): string => {
    if (mvp >= 85) return 'A+'
    if (mvp >= 76) return 'A'
    if (mvp >= 68) return 'A-'
    if (mvp >= 60) return 'B+'
    if (mvp >= 52) return 'B'
    if (mvp >= 44) return 'B-'
    return 'C'
  }

  const mockPrice = (ticker: string): number => {
    const v = seeded(ticker, 11)
    // Spread across a believable range; ETFs/bonds lower, growth higher.
    const price = 18 + v * 960
    return Number(price.toFixed(2))
  }

  const mockDayChange = (ticker: string): number => {
    // -3% to +5%, biased slightly positive.
    return Number(((seeded(ticker, 12) - 0.4) * 0.08).toFixed(4))
  }

  const monthsTracked = (ticker: string): number => {
    return 1 + Math.round(seeded(ticker, 13) * 28)
  }

  // 16-point sparkline trending with the day change, deterministic.
  const sparkValues = (ticker: string, cagr = 0.1): number[] => {
    const up = mockDayChange(ticker) >= 0
    const out: number[] = []
    let v = 100
    for (let i = 0; i < 16; i++) {
      const drift = (up ? 1 : -1) * (0.4 + cagr) * 0.6
      const noise = (seeded(ticker, 20 + i) - 0.5) * 2.4
      v += drift + noise
      out.push(Number(v.toFixed(2)))
    }
    return out
  }

  return { themeOf, ratingLetter, mockPrice, mockDayChange, monthsTracked, sparkValues }
}
