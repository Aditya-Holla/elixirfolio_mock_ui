// Consumer cluster palette. The engine returns opaque statistical movement
// clusters (e.g. "cluster 3" / "Cluster A"). We never surface the raw label as
// text. Instead each cluster maps deterministically by index to a stable color
// and a friendly, human role name used only in the court legend. Mapping is by
// cluster index so colors stay stable within a session.
//
// Palette is from section 8 of the brief.
export interface ClusterMeta {
  key: string
  name: string
  color: string
}

export const CLUSTER_PALETTE: ClusterMeta[] = [
  { key: 'growth', name: 'Growth', color: '#6b6fc4' },
  { key: 'broad', name: 'Broad market', color: '#3f7fb0' },
  { key: 'defensive', name: 'Defensive', color: '#2f8f6e' },
  { key: 'bonds', name: 'Bonds', color: '#b5852f' },
  { key: 'commodities', name: 'Gold and commodities', color: '#c0688f' },
  { key: 'international', name: 'International', color: '#c06a3e' },
]

// Stable index from a cluster label. Mirrors the engine-side logic in the
// website app (analysis/_shared.ts): single letters map A=0, B=1, ...; anything
// else is hashed. Kept identical so colors line up with engine output.
export function clusterIndex(label: string): number {
  if (!label) return 0
  const trimmed = label.replace(/^cluster\s*/i, '').trim()
  if (trimmed.length === 1) {
    const code = trimmed.toUpperCase().charCodeAt(0)
    if (code >= 65 && code <= 90) return code - 65
    const digit = Number(trimmed)
    if (!Number.isNaN(digit)) return digit
  }
  const asNumber = Number(trimmed)
  if (!Number.isNaN(asNumber)) return asNumber
  let h = 0
  for (let i = 0; i < label.length; i++) h = (h * 31 + label.charCodeAt(i)) >>> 0
  return h
}

export function clusterMeta(label: string): ClusterMeta {
  const idx = clusterIndex(label)
  return CLUSTER_PALETTE[idx % CLUSTER_PALETTE.length]!
}

export function clusterColor(label: string): string {
  return clusterMeta(label).color
}
