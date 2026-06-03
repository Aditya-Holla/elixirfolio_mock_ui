// Asset roles, the v0.6 team-position framing. Every player gets a role derived
// from its offense/defense contribution, so the roster reads like a team sheet:
//   GS Growth Star    carries the offense
//   IA Income Anchor  stable, holds the line, pays you to wait
//   DP Defensive Pick low-correlation cushion for the drops
//   AS All-rounder    versatile, plays multiple roles
// These are display roles only; Darwin still sizes by risk-adjusted contribution.

export type RoleKey = 'GS' | 'IA' | 'DP' | 'AS'

export interface AssetRole {
  key: RoleKey
  label: string
  badgeClass: string
}

const ROLE_META: Record<RoleKey, { label: string, badgeClass: string }> = {
  GS: { label: 'Growth Star', badgeClass: 'bg-sage text-white' },
  IA: { label: 'Income Anchor', badgeClass: 'bg-sage-soft text-sage-deep' },
  DP: { label: 'Defensive Pick', badgeClass: 'bg-forest text-white' },
  AS: { label: 'All-rounder', badgeClass: 'bg-[#fce9e6] text-loss' },
}

export function useAssetRole() {
  const roleKey = (player: Pick<Player, 'offensive_contribution' | 'defensive_contribution'>): RoleKey => {
    const off = player.offensive_contribution
    const def = player.defensive_contribution
    if (off >= 0.55 && off >= def) return 'GS'
    if (def >= 0.6 && off < 0.45) return 'DP'
    if (def >= 0.5) return 'IA'
    return 'AS'
  }

  const role = (player: Pick<Player, 'offensive_contribution' | 'defensive_contribution'>): AssetRole => {
    const key = roleKey(player)
    return { key, ...ROLE_META[key] }
  }

  return { role, roleKey, ROLE_META }
}
