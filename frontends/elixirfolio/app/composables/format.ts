// Small formatting helpers, auto-imported. Plain framing first: percentages and
// dollars, with the finance-jargon stats kept terse for the advanced view.

export const pct = (v: number | null | undefined, digits = 0): string => {
  if (v == null || Number.isNaN(v)) return '--'
  return `${(v * 100).toFixed(digits)}%`
}

export const pct1 = (v: number | null | undefined): string => pct(v, 1)

export const dec2 = (v: number | null | undefined): string => {
  if (v == null || Number.isNaN(v)) return '--'
  return v.toFixed(2)
}

export const money = (v: number | null | undefined, digits = 0): string => {
  if (v == null || Number.isNaN(v)) return '--'
  return v.toLocaleString('en-US', {
    style: 'currency',
    currency: 'USD',
    minimumFractionDigits: digits,
    maximumFractionDigits: digits,
  })
}

// Which quadrant a player sits in, using defensive (x) and offensive (y), both
// 0 to 1. Exact words from the brief.
export const courtQuadrant = (defensive: number, offensive: number): CourtQuadrant => {
  const def = defensive >= 0.5
  const off = offensive >= 0.5
  if (off && def) return 'Two-way players'
  if (off && !def) return 'Pure offense'
  if (!off && def) return 'Pure defense'
  return 'Bench'
}

// MVP score tier for badges (section 8).
export type MvpTier = 'strong' | 'mid' | 'weak'

export const mvpTier = (score: number): MvpTier => {
  if (score >= 65) return 'strong'
  if (score >= 45) return 'mid'
  return 'weak'
}

export const mvpTierClasses = (score: number): string => {
  switch (mvpTier(score)) {
    case 'strong': return 'bg-sage-soft text-sage-deep'
    case 'mid': return 'bg-[#eceadf] text-soft'
    default: return 'bg-[#f3e0db] text-loss'
  }
}
