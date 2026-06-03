// The asset universe the draft search runs over. The existing API has no ticker
// search endpoint (only a fields lookup for known symbols), so we search a
// curated, named universe on the client. Each entry carries a cluster letter so
// that, when the live engine is unavailable, the mock analytics can place the
// player in a believable movement cluster. Cluster letters map A to F onto the
// consumer palette indices (growth, broad market, defensive, bonds,
// commodities, international).

export interface UniverseAsset {
  ticker: string
  name: string
  cluster: string // single letter A to F, see clusters.ts
  kind: 'stock' | 'etf' | 'bond' | 'commodity'
}

const UNIVERSE: UniverseAsset[] = [
  // Broad market (B)
  { ticker: 'SPY', name: 'SPDR S&P 500 ETF', cluster: 'B', kind: 'etf' },
  { ticker: 'VOO', name: 'Vanguard S&P 500 ETF', cluster: 'B', kind: 'etf' },
  { ticker: 'VTI', name: 'Vanguard Total Stock Market ETF', cluster: 'B', kind: 'etf' },
  { ticker: 'QQQ', name: 'Invesco QQQ Trust', cluster: 'A', kind: 'etf' },
  { ticker: 'DIA', name: 'SPDR Dow Jones Industrial Average ETF', cluster: 'B', kind: 'etf' },
  // Growth stocks (A)
  { ticker: 'AAPL', name: 'Apple Inc.', cluster: 'A', kind: 'stock' },
  { ticker: 'MSFT', name: 'Microsoft Corporation', cluster: 'A', kind: 'stock' },
  { ticker: 'GOOGL', name: 'Alphabet Inc.', cluster: 'A', kind: 'stock' },
  { ticker: 'AMZN', name: 'Amazon.com Inc.', cluster: 'A', kind: 'stock' },
  { ticker: 'META', name: 'Meta Platforms Inc.', cluster: 'A', kind: 'stock' },
  { ticker: 'NVDA', name: 'NVIDIA Corporation', cluster: 'A', kind: 'stock' },
  { ticker: 'TSLA', name: 'Tesla Inc.', cluster: 'A', kind: 'stock' },
  { ticker: 'AMD', name: 'Advanced Micro Devices', cluster: 'A', kind: 'stock' },
  { ticker: 'CRM', name: 'Salesforce Inc.', cluster: 'A', kind: 'stock' },
  { ticker: 'NFLX', name: 'Netflix Inc.', cluster: 'A', kind: 'stock' },
  // Defensive (C)
  { ticker: 'JNJ', name: 'Johnson & Johnson', cluster: 'C', kind: 'stock' },
  { ticker: 'KO', name: 'The Coca-Cola Company', cluster: 'C', kind: 'stock' },
  { ticker: 'PG', name: 'Procter & Gamble', cluster: 'C', kind: 'stock' },
  { ticker: 'PEP', name: 'PepsiCo Inc.', cluster: 'C', kind: 'stock' },
  { ticker: 'WMT', name: 'Walmart Inc.', cluster: 'C', kind: 'stock' },
  { ticker: 'COST', name: 'Costco Wholesale', cluster: 'C', kind: 'stock' },
  { ticker: 'XLP', name: 'Consumer Staples Select Sector SPDR', cluster: 'C', kind: 'etf' },
  { ticker: 'XLU', name: 'Utilities Select Sector SPDR', cluster: 'C', kind: 'etf' },
  { ticker: 'BRK.B', name: 'Berkshire Hathaway Inc.', cluster: 'C', kind: 'stock' },
  // Bonds (D)
  { ticker: 'TLT', name: 'iShares 20+ Year Treasury Bond ETF', cluster: 'D', kind: 'bond' },
  { ticker: 'IEF', name: 'iShares 7-10 Year Treasury Bond ETF', cluster: 'D', kind: 'bond' },
  { ticker: 'BND', name: 'Vanguard Total Bond Market ETF', cluster: 'D', kind: 'bond' },
  { ticker: 'AGG', name: 'iShares Core U.S. Aggregate Bond ETF', cluster: 'D', kind: 'bond' },
  { ticker: 'LQD', name: 'iShares Investment Grade Corporate Bond ETF', cluster: 'D', kind: 'bond' },
  { ticker: 'SHY', name: 'iShares 1-3 Year Treasury Bond ETF', cluster: 'D', kind: 'bond' },
  // Commodities and gold (E)
  { ticker: 'GLD', name: 'SPDR Gold Shares', cluster: 'E', kind: 'commodity' },
  { ticker: 'IAU', name: 'iShares Gold Trust', cluster: 'E', kind: 'commodity' },
  { ticker: 'SLV', name: 'iShares Silver Trust', cluster: 'E', kind: 'commodity' },
  { ticker: 'DBC', name: 'Invesco DB Commodity Index Tracking Fund', cluster: 'E', kind: 'commodity' },
  { ticker: 'USO', name: 'United States Oil Fund', cluster: 'E', kind: 'commodity' },
  // International (F)
  { ticker: 'VEA', name: 'Vanguard FTSE Developed Markets ETF', cluster: 'F', kind: 'etf' },
  { ticker: 'VWO', name: 'Vanguard FTSE Emerging Markets ETF', cluster: 'F', kind: 'etf' },
  { ticker: 'EFA', name: 'iShares MSCI EAFE ETF', cluster: 'F', kind: 'etf' },
  { ticker: 'EEM', name: 'iShares MSCI Emerging Markets ETF', cluster: 'F', kind: 'etf' },
  { ticker: 'VXUS', name: 'Vanguard Total International Stock ETF', cluster: 'F', kind: 'etf' },
]

const BY_TICKER = new Map(UNIVERSE.map(a => [a.ticker, a]))

export function useTickerUniverse() {
  const search = (query: string, limit = 8): UniverseAsset[] => {
    const q = query.trim().toUpperCase()
    if (!q) return []
    const starts: UniverseAsset[] = []
    const contains: UniverseAsset[] = []
    for (const asset of UNIVERSE) {
      const t = asset.ticker.toUpperCase()
      const n = asset.name.toUpperCase()
      if (t.startsWith(q) || n.startsWith(q)) starts.push(asset)
      else if (t.includes(q) || n.includes(q)) contains.push(asset)
    }
    return [...starts, ...contains].slice(0, limit)
  }

  const lookup = (ticker: string): UniverseAsset | undefined => BY_TICKER.get(ticker.toUpperCase())

  const nameFor = (ticker: string): string => lookup(ticker)?.name ?? ticker

  const clusterFor = (ticker: string): string => lookup(ticker)?.cluster ?? 'A'

  // Listing exchange. Illustrative: funds list on NYSE Arca, growth names skew
  // Nasdaq, the rest NYSE. A real build would carry the true listing exchange.
  const exchangeFor = (ticker: string): string => {
    const a = lookup(ticker)
    if (!a) return 'NYSE'
    if (a.kind === 'etf' || a.kind === 'bond' || a.kind === 'commodity') return 'NYSE Arca'
    return a.cluster === 'A' || a.cluster === 'F' ? 'Nasdaq' : 'NYSE'
  }

  return { search, lookup, nameFor, clusterFor, exchangeFor, all: UNIVERSE }
}

export const EXCHANGES = ['Nasdaq', 'NYSE', 'NYSE Arca']
