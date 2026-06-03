// Versatile asset categories for the Inspo board and the Curated Watchlists
// draft source. These go beyond the offense/defense court: they are the kinds of
// themes an investor actually scouts by (AI, dividends, defensives, rates, gold,
// international). Each carries a short description and a named ticker list.
//
// Stub note: this is a curated seed list. A real build would back these with the
// engine's theme/screen data.

export interface ThemeAsset {
  ticker: string
  name: string
}

export interface Theme {
  key: string
  name: string
  blurb: string
  icon: string
  accent: string // hex for the category dot
  assets: ThemeAsset[]
}

const THEMES: Theme[] = [
  {
    key: 'ai-semis',
    name: 'AI & Semiconductors',
    blurb: 'The picks and shovels of the AI build-out: chips, fabs, infrastructure.',
    icon: 'i-lucide-cpu',
    accent: '#6b6fc4',
    assets: [
      { ticker: 'NVDA', name: 'NVIDIA Corporation' },
      { ticker: 'AMD', name: 'Advanced Micro Devices' },
      { ticker: 'AVGO', name: 'Broadcom Inc.' },
      { ticker: 'ASML', name: 'ASML Holding' },
      { ticker: 'TSM', name: 'Taiwan Semiconductor' },
      { ticker: 'MSFT', name: 'Microsoft Corporation' },
    ],
  },
  {
    key: 'big-tech',
    name: 'Big Tech',
    blurb: 'The platforms reshaping how the world works, shops, and pays.',
    icon: 'i-lucide-globe',
    accent: '#3f7fb0',
    assets: [
      { ticker: 'AAPL', name: 'Apple Inc.' },
      { ticker: 'GOOGL', name: 'Alphabet Inc.' },
      { ticker: 'AMZN', name: 'Amazon.com Inc.' },
      { ticker: 'META', name: 'Meta Platforms Inc.' },
      { ticker: 'NFLX', name: 'Netflix Inc.' },
    ],
  },
  {
    key: 'dividend',
    name: 'Dividend Quality',
    blurb: 'Companies that have paid you to wait, decade after decade.',
    icon: 'i-lucide-banknote',
    accent: '#2f8f6e',
    assets: [
      { ticker: 'KO', name: 'The Coca-Cola Company' },
      { ticker: 'PG', name: 'Procter & Gamble' },
      { ticker: 'PEP', name: 'PepsiCo Inc.' },
      { ticker: 'JNJ', name: 'Johnson & Johnson' },
      { ticker: 'COST', name: 'Costco Wholesale' },
      { ticker: 'WMT', name: 'Walmart Inc.' },
    ],
  },
  {
    key: 'defensive',
    name: 'Defensive & Staples',
    blurb: 'Low-volatility names that hold up when the market gets ugly.',
    icon: 'i-lucide-shield',
    accent: '#557a51',
    assets: [
      { ticker: 'XLP', name: 'Consumer Staples Select Sector SPDR' },
      { ticker: 'XLU', name: 'Utilities Select Sector SPDR' },
      { ticker: 'BRK.B', name: 'Berkshire Hathaway Inc.' },
      { ticker: 'JNJ', name: 'Johnson & Johnson' },
    ],
  },
  {
    key: 'bonds',
    name: 'Bonds & Rates',
    blurb: 'Ballast. They tend to zig when your equities zag.',
    icon: 'i-lucide-landmark',
    accent: '#b5852f',
    assets: [
      { ticker: 'TLT', name: 'iShares 20+ Year Treasury Bond ETF' },
      { ticker: 'IEF', name: 'iShares 7-10 Year Treasury Bond ETF' },
      { ticker: 'BND', name: 'Vanguard Total Bond Market ETF' },
      { ticker: 'AGG', name: 'iShares Core U.S. Aggregate Bond ETF' },
      { ticker: 'LQD', name: 'iShares Investment Grade Corporate Bond ETF' },
    ],
  },
  {
    key: 'commodities',
    name: 'Gold & Commodities',
    blurb: 'Hard assets for inflation and a hedge that marches to its own beat.',
    icon: 'i-lucide-gem',
    accent: '#c0688f',
    assets: [
      { ticker: 'GLD', name: 'SPDR Gold Shares' },
      { ticker: 'IAU', name: 'iShares Gold Trust' },
      { ticker: 'SLV', name: 'iShares Silver Trust' },
      { ticker: 'DBC', name: 'Invesco DB Commodity Index Tracking Fund' },
    ],
  },
  {
    key: 'international',
    name: 'International',
    blurb: 'The two-thirds of the world economy that is not the United States.',
    icon: 'i-lucide-map',
    accent: '#c06a3e',
    assets: [
      { ticker: 'VEA', name: 'Vanguard FTSE Developed Markets ETF' },
      { ticker: 'VWO', name: 'Vanguard FTSE Emerging Markets ETF' },
      { ticker: 'EFA', name: 'iShares MSCI EAFE ETF' },
      { ticker: 'VXUS', name: 'Vanguard Total International Stock ETF' },
    ],
  },
]

export function useThemes() {
  const list = (): Theme[] => THEMES
  const get = (key: string): Theme | undefined => THEMES.find(t => t.key === key)
  return { list, get }
}
