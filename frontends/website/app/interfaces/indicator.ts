export interface EntityPerformances {
  daily: PerformanceObject[]
  monthly: PerformanceObject[]
}
export interface PerformanceChartEntity {
  id: string | number
  type: string
  name: string
  performances?: EntityPerformances
}

export interface Indicator {
  id: string | number
  type: string
  name: string
  color?: string
  performances: EntityPerformances
  cagr?: string | null
  standardDeviation?: string | null
  peakDrawDown?: string | null
  sharpeRatio?: string | null
  marRatio?: string | null
}
