// Hall of Fame data. The existing API does not expose 13F / institutional
// holdings (searched: no 13F, guru, or holdings endpoints), so this is a clearly
// labelled STUB seed dataset of public 13F filings for a handful of well-known
// investors. Swap `INVESTORS` for a real 13F ingestion when one exists; the rest
// of the UI (detail, copy, cherry-pick) is already real and runs player-analysis
// on whatever tickers land in the roster.
//
// Figures are approximate and illustrative. 13F filings are reported with a lag.

export interface HofHolding {
  ticker: string
  name: string
  weight: number // share of the reported equity portfolio, 0 to 1
}

export interface HofInvestor {
  slug: string
  name: string
  firm: string
  blurb: string
  equityAum: number // reported equity portfolio value, USD
  holdings: HofHolding[]
}

const INVESTORS: HofInvestor[] = [
  {
    slug: 'warren-buffett',
    name: 'Warren Buffett',
    firm: 'Berkshire Hathaway',
    blurb: 'Buys wonderful businesses at fair prices and holds them. Concentrated, patient, allergic to hype.',
    equityAum: 299_000_000_000,
    holdings: [
      { ticker: 'AAPL', name: 'Apple Inc.', weight: 0.402 },
      { ticker: 'AXP', name: 'American Express', weight: 0.155 },
      { ticker: 'BAC', name: 'Bank of America', weight: 0.112 },
      { ticker: 'KO', name: 'The Coca-Cola Company', weight: 0.094 },
      { ticker: 'CVX', name: 'Chevron Corporation', weight: 0.063 },
      { ticker: 'OXY', name: 'Occidental Petroleum', weight: 0.045 },
      { ticker: 'MCO', name: 'Moody\'s Corporation', weight: 0.041 },
      { ticker: 'KHC', name: 'The Kraft Heinz Company', weight: 0.038 },
      { ticker: 'CB', name: 'Chubb Limited', weight: 0.030 },
      { ticker: 'DVA', name: 'DaVita Inc.', weight: 0.020 },
    ],
  },
  {
    slug: 'ray-dalio',
    name: 'Ray Dalio',
    firm: 'Bridgewater Associates',
    blurb: 'Built the all-weather idea: spread risk across assets that move differently, so no single storm sinks you.',
    equityAum: 19_500_000_000,
    holdings: [
      { ticker: 'SPY', name: 'SPDR S&P 500 ETF', weight: 0.120 },
      { ticker: 'IVV', name: 'iShares Core S&P 500 ETF', weight: 0.110 },
      { ticker: 'GLD', name: 'SPDR Gold Shares', weight: 0.095 },
      { ticker: 'VWO', name: 'Vanguard FTSE Emerging Markets ETF', weight: 0.090 },
      { ticker: 'IEMG', name: 'iShares Core MSCI Emerging Markets ETF', weight: 0.085 },
      { ticker: 'EEM', name: 'iShares MSCI Emerging Markets ETF', weight: 0.070 },
      { ticker: 'PG', name: 'Procter & Gamble', weight: 0.055 },
      { ticker: 'KO', name: 'The Coca-Cola Company', weight: 0.045 },
      { ticker: 'JNJ', name: 'Johnson & Johnson', weight: 0.040 },
      { ticker: 'WMT', name: 'Walmart Inc.', weight: 0.035 },
    ],
  },
  {
    slug: 'bill-ackman',
    name: 'Bill Ackman',
    firm: 'Pershing Square',
    blurb: 'Runs a tight book of high-conviction names. A handful of businesses he knows cold, sized large.',
    equityAum: 12_300_000_000,
    holdings: [
      { ticker: 'CMG', name: 'Chipotle Mexican Grill', weight: 0.205 },
      { ticker: 'QSR', name: 'Restaurant Brands International', weight: 0.190 },
      { ticker: 'HLT', name: 'Hilton Worldwide', weight: 0.180 },
      { ticker: 'CP', name: 'Canadian Pacific Kansas City', weight: 0.150 },
      { ticker: 'HHH', name: 'Howard Hughes Holdings', weight: 0.110 },
      { ticker: 'GOOG', name: 'Alphabet Inc.', weight: 0.095 },
      { ticker: 'NKE', name: 'Nike Inc.', weight: 0.070 },
    ],
  },
  {
    slug: 'michael-burry',
    name: 'Michael Burry',
    firm: 'Scion Asset Management',
    blurb: 'The contrarian from The Big Short. A small, sharply opinionated book that changes with his read of the cycle.',
    equityAum: 77_000_000,
    holdings: [
      { ticker: 'JD', name: 'JD.com Inc.', weight: 0.210 },
      { ticker: 'BABA', name: 'Alibaba Group', weight: 0.200 },
      { ticker: 'BIDU', name: 'Baidu Inc.', weight: 0.130 },
      { ticker: 'GOOG', name: 'Alphabet Inc.', weight: 0.120 },
      { ticker: 'ACIC', name: 'American Coastal Insurance', weight: 0.100 },
      { ticker: 'MOH', name: 'Molina Healthcare', weight: 0.090 },
      { ticker: 'CI', name: 'The Cigna Group', weight: 0.080 },
    ],
  },
]

export function useHallOfFame() {
  const list = (): HofInvestor[] => INVESTORS
  const get = (slug: string): HofInvestor | undefined => INVESTORS.find(i => i.slug === slug)
  return { list, get }
}
