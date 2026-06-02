export interface PerformanceObject {
  performance: number
  date: string
}

export interface OptimizerPerformance {
  name: string
  performances: PerformanceObject[]
}

export interface MetricsObject {
  annualized_volatility: number
  cagr: number
  calmar_ratio: number
  max_drawdown: number
  sharpe_ratio: number
  standard_deviation: number
}

export interface OptimizedResult {
  performances: OptimizerPerformance[]
  allocations: OptimizerPerformance[]
  monthlyReturns: object
  returns: OptimizerPerformance[]
  metrics: MetricsObject
}

export interface Player {
  uuid: string
  id: number | string | null
  name: string | null
  type: string
  min: number
  max: number
  isExcluded?: boolean
}

export interface DarwinPortfolioGroup {
  name: string
  description?: string | null
}

export interface DarwinPortfolioPlayer {
  id: number | string
  player_id: string
  symbol: string
  name: string
  type: string
  min: number
  max: number
  is_diversified_asset: boolean
}

export interface DarwinPortfolioEngine {
  name: string
  version: number
}

export interface DarwinPortfolioSelectEvent {
  engine: number
  portfolio: DarwinPortfolio
  allocationAccessibility: boolean
}

export interface DarwinPortfolio {
  group?: DarwinPortfolioGroup
  players: DarwinPortfolioPlayer[]
  configuration: Record<string, string | number | null>
  engine?: DarwinPortfolioEngine
}

export interface Darwin5Player {
  id: string
  min: number | string
  max: number | string
  type: string
}

export interface Darwin5State {
  configuration?: Record<string, unknown> & { risk_levels?: string[] }
  players?: Darwin5Player[]
}

export interface Darwin5Indicator {
  id: string
  type: string
}

export interface Darwin5PortfolioMetrics {
  cagr: number
  standard_deviation: number
  max_draw_down: number
  sharpe_ratio: number
  calmar_ratio?: number
  annualized_volatility?: number
}

export interface Darwin5AllocationPlayer {
  id: string
  name: string
  type: string
  allocation: number
}

export interface Darwin5OptimizationResult {
  optimization_id: string
  execution_date: string
  allocation_date: string
  portfolio_metrics: Record<string, Darwin5PortfolioMetrics>
  current_allocation: Darwin5AllocationPlayer[]
  warnings: Record<string, unknown> | null
}

export interface RetirementProjection {
  strategy: {
    label: string
    cagr_used: number
    effective_return: number
    final_value: number
    total_contribution: number
    growth_multiple: number
  }
  benchmark: {
    label: string
    cagr_used: number
    effective_return: number
    final_value: number
    total_contribution: number
    growth_multiple: number
  }
  retirement: {
    withdrawal_amount: number
    inflation_rate: number
    management_fee: number
    initial_annual_withdrawal: number
    strategy_runway_years: number
    strategy_depleted: boolean
    benchmark_runway_years: number
    benchmark_depleted: boolean
    both_sustain: boolean
    runway_advantage_years: number
  }
  inputs: {
    initial_investment: number
    annual_contribution: number
    years: number
    account_type: string
  }
  replay: {
    period_label?: string
    has_actual_data?: boolean
    up_capture?: number
    down_capture?: number
    mode_used?: string
  }
}
