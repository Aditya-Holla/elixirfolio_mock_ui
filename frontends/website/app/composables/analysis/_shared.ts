export const CLUSTER_COLORS = [
  '#6b8aad', '#7ba68c', '#c4a46d', '#b07878', '#8e7cb0',
  '#5ca8a8', '#d18f5a', '#9aa86b', '#a87ba6', '#6f7d8c',
]

export const CLUSTER_SYMBOLS = [
  'circle', 'square', 'diamond', 'cross', 'x',
  'triangle-up', 'triangle-down', 'pentagon', 'hexagon', 'star',
]

export function clusterIndex(label: string): number {
  if (!label) return 0
  const letter = label.startsWith('Cluster ') ? label.slice(8) : label
  if (letter.length === 1) {
    const idx = letter.toUpperCase().charCodeAt(0) - 65
    if (idx >= 0 && idx < CLUSTER_SYMBOLS.length) return idx
  }
  let h = 0
  for (let i = 0; i < label.length; i++) h = (h * 31 + label.charCodeAt(i)) >>> 0
  return h % CLUSTER_SYMBOLS.length
}

export function allocationHtml(weights: Record<string, number>): string {
  const sorted = Object.entries(weights).sort(([, a], [, b]) => b - a)
  const rows = sorted.map(([t, w]) => `<br>${t}&nbsp;&nbsp;&nbsp;&nbsp;${(w * 100).toFixed(1)}%`).join('')
  return `<b>Allocation</b>${rows}`
}
