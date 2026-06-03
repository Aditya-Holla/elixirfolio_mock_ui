// The player court chart geometry. This is a restyled copy of the website's
// usePlayerContributionChart (analysis/usePlayerContributionChart.ts). The
// offense/defense quadrant math is preserved exactly: x is defensive
// contribution, y is offensive contribution, both 0 to 1; bubble size scales as
// 10 + (mvp/100)*22, adjusted for the consumer canvas; quadrant labels use the
// exact brief wording. Color is the player's cluster from the consumer palette;
// cluster id text is never surfaced.

import { computed, type Ref } from 'vue'

const QUADRANT_LABELS: Array<[number, number, string]> = [
  [0.25, 0.75, 'Pure offense'],
  [0.75, 0.75, 'Two-way players'],
  [0.25, 0.25, 'Bench'],
  [0.75, 0.25, 'Pure defense'],
]

// dimTickers are faded on the court (e.g. candidates not on the team).
export function usePlayerCourt(bundle: Ref<AnalyticsBundle | null>, dimTickers: Ref<string[]>) {
  return computed(() => {
    if (!bundle.value) return { data: [], layout: {} }
    const points = bundle.value.quadrant?.points ?? []
    const players = bundle.value.players ?? []
    const playerMap = Object.fromEntries(players.map(p => [p.ticker, p]))
    const excluded = new Set(dimTickers.value)

    // Group by cluster so each cluster is one trace with a stable palette color.
    const byCluster = new Map<string, QuadrantPoint[]>()
    for (const pt of points) {
      const key = pt.cluster_label
      if (!byCluster.has(key)) byCluster.set(key, [])
      byCluster.get(key)!.push(pt)
    }
    const sorted = [...byCluster.entries()].sort(([a], [b]) => clusterIndex(a) - clusterIndex(b))

    const data = sorted.map(([label, pts]) => {
      const meta = clusterMeta(label)
      return {
        x: pts.map(p => p.x),
        y: pts.map(p => p.y),
        text: pts.map(p => p.ticker),
        textposition: 'top center',
        textfont: { color: '#17251b', size: 11, family: 'Inter, sans-serif' },
        mode: 'markers+text',
        name: meta.name,
        type: 'scatter',
        marker: {
          // Bubble size scales with MVP (consumer canvas tuning of the engine's
          // 10 + (mvp/100)*22).
          size: pts.map(p => 14 + (p.mvp_score / 100) * 30),
          color: meta.color,
          // Partial-history players get a subtle ring so the user knows the score
          // rests on thinner data.
          line: {
            width: pts.map(p => (p.partial_history ? 3 : 1.5)),
            color: pts.map(p => (p.partial_history ? '#ffffff' : 'rgba(255,255,255,0.9)')),
          },
          opacity: pts.map(p => (excluded.has(p.ticker) ? 0.2 : 0.95)),
        },
        customdata: pts.map(p => [
          Math.round(p.mvp_score),
          Math.round((playerMap[p.ticker]?.confidence ?? 1) * 100),
          p.ticker,
        ]),
        hovertemplate:
          '<b>%{customdata[2]}</b><br>'
          + 'Defensive: %{x:.0%}<br>'
          + 'Offensive: %{y:.0%}<br>'
          + 'Coverage: %{customdata[1]:.0f}%<br>'
          + 'MVP: %{customdata[0]:.0f}<extra></extra>',
        hoverlabel: { bgcolor: '#1b2e21', font: { color: '#ffffff', family: 'Inter, sans-serif' }, bordercolor: '#1b2e21' },
      }
    })

    const annotations = QUADRANT_LABELS.map(([qx, qy, qtext]) => ({
      x: qx,
      y: qy,
      text: qtext,
      xref: 'paper',
      yref: 'paper',
      showarrow: false,
      xanchor: 'center',
      yanchor: 'middle',
      font: { color: '#8a9889', size: 13, family: 'Inter, sans-serif' },
      opacity: 0.8,
    }))

    return {
      data,
      layout: {
        height: 520,
        margin: { l: 64, r: 24, t: 24, b: 76 },
        font: { family: 'Inter, sans-serif', color: '#5a6b5c' },
        xaxis: {
          title: { text: 'Defensive, cushions losses', font: { size: 13, color: '#5a6b5c' } },
          range: [-0.02, 1.06],
          dtick: 0.2,
          tickformat: '.0%',
          zeroline: false,
          gridcolor: 'rgba(224,224,212,0.7)',
        },
        yaxis: {
          title: { text: 'Offensive, adds to returns', font: { size: 13, color: '#5a6b5c' } },
          range: [-0.02, 1.06],
          dtick: 0.2,
          tickformat: '.0%',
          zeroline: false,
          gridcolor: 'rgba(224,224,212,0.7)',
        },
        shapes: [
          { type: 'rect', x0: 0, x1: 0.5, y0: 0.5, y1: 1.0, xref: 'x', yref: 'y', layer: 'below', fillcolor: 'rgba(124,155,117,0.06)', line: { width: 0 } },
          { type: 'rect', x0: 0.5, x1: 1.0, y0: 0.5, y1: 1.0, xref: 'x', yref: 'y', layer: 'below', fillcolor: 'rgba(124,155,117,0.14)', line: { width: 0 } },
          { type: 'rect', x0: 0, x1: 0.5, y0: 0, y1: 0.5, xref: 'x', yref: 'y', layer: 'below', fillcolor: 'rgba(138,152,137,0.05)', line: { width: 0 } },
          { type: 'rect', x0: 0.5, x1: 1.0, y0: 0, y1: 0.5, xref: 'x', yref: 'y', layer: 'below', fillcolor: 'rgba(63,127,176,0.07)', line: { width: 0 } },
          { type: 'line', x0: 0.5, x1: 0.5, y0: 0, y1: 1, xref: 'x', yref: 'paper', line: { color: 'rgba(138,152,137,0.4)', dash: 'dot' } },
          { type: 'line', x0: 0, x1: 1, y0: 0.5, y1: 0.5, xref: 'paper', yref: 'y', line: { color: 'rgba(138,152,137,0.4)', dash: 'dot' } },
        ],
        annotations,
        legend: { orientation: 'h', y: -0.2, font: { size: 12, color: '#5a6b5c' } },
        hovermode: 'closest',
        paper_bgcolor: 'rgba(0,0,0,0)',
        plot_bgcolor: 'rgba(0,0,0,0)',
      },
    }
  })
}
