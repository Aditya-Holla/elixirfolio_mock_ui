// Player and analytics shapes returned by the Darwin v5 player-analysis engine.
// See the build brief section 3a for the source contract. These are
// auto-imported across the app via the interfaces/** import dir.

export interface Player {
  ticker: string
  // Display name. The engine uses `player` or `fullName` depending on context.
  player?: string
  fullName?: string
  cluster_label: string
  mvp_score: number
  offensive_contribution: number // 0 to 1
  defensive_contribution: number // 0 to 1
  cagr: number // decimal
  annualized_volatility: number // decimal
  sharpe_ratio: number
  max_drawdown: number // decimal magnitude
  mar_ratio: number
  confidence: number // 0 to 1, coverage of price history
  partial_history: boolean
  is_foundation: boolean
  // Client-side roster state. True when the player is on the team (fielded), not
  // just in the drafted pool.
  onTeam?: boolean
}

export interface QuadrantPoint {
  ticker: string
  cluster_label: string
  x: number // defensive_contribution, 0 to 1
  y: number // offensive_contribution, 0 to 1
  mvp_score: number
  partial_history?: boolean
}

export interface AnalyticsBundle {
  players: Player[]
  quadrant: {
    points: QuadrantPoint[]
  }
}

// A drafted roster entry the user added before any analysis has returned.
export interface RosterTicker {
  ticker: string
  name: string
}

// The four quadrants of the court, by the exact brief wording.
export type CourtQuadrant = 'Pure offense' | 'Two-way players' | 'Bench' | 'Pure defense'
