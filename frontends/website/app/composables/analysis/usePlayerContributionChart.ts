import { computed, ref, type Ref } from 'vue'
import { CLUSTER_COLORS, CLUSTER_SYMBOLS, clusterIndex } from './_shared'

export function usePlayerContributionChart(bundle: Ref<any>, excludedPlayers: Ref<string[]> = ref([])) {
  return computed(() => {
    if (!bundle.value) return { data: [], layout: {} }
    const b = bundle.value
    const points: any[] = b.quadrant?.points ?? []
    const players: any[] = b.players ?? []
    const playerMap = Object.fromEntries(players.map((p: any) => [p.ticker, p]))
    const displayName = (name: string) => name.length > 10 ? name.slice(0, 10) + '…' : name
    const excluded = new Set(excludedPlayers.value)

    const byCluster = new Map<string, any[]>()
    for (const pt of points) {
      const k = pt.cluster_label as string
      if (!byCluster.has(k)) byCluster.set(k, [])
      byCluster.get(k)!.push(pt)
    }
    const sortedClusters = [...byCluster.entries()].sort(([a], [c]) => clusterIndex(a) - clusterIndex(c))

    const data = sortedClusters.map(([lbl, pts]) => {
      const cidx = clusterIndex(lbl)
      return {
        x: pts.map((p: any) => p.x),
        y: pts.map((p: any) => p.y),
        text: pts.map((p: any) => displayName(p.ticker) + (p.partial_history ? ' ◑' : '')),
        mode: 'markers',
        name: lbl,
        marker: {
          size: pts.map((p: any) => 10 + (p.mvp_score / 100) * 22),
          color: CLUSTER_COLORS[cidx % CLUSTER_COLORS.length],
          symbol: CLUSTER_SYMBOLS[cidx % CLUSTER_SYMBOLS.length],
          line: { width: 1, color: 'white' },
          opacity: pts.map((p: any) => excluded.has(p.ticker) ? 0.15 : 1),
        },
        customdata: pts.map((p: any) => [
          p.mvp_score,
          p.cluster_label,
          Math.round((playerMap[p.ticker]?.confidence ?? 1) * 100),
          p.ticker + (p.partial_history ? ' ◑' : ''),
        ]),
        hovertemplate:
          '<b>%{customdata[3]}</b><br>' +
          'Defensive: %{x:.0%}<br>' +
          'Offensive: %{y:.0%}<br>' +
          'Coverage: %{customdata[2]:.0f}%<br>' +
          'Cluster: %{customdata[1]}<br>' +
          'MVP Score: %{customdata[0]:.0f}<extra></extra>',
        hoverlabel: { bgcolor: 'white', font: { color: 'black' }, bordercolor: '#cccccc' },
      }
    })

    const annotations: any[] = points.map((pt: any) => ({
      x: pt.x, y: pt.y,
      text: displayName(pt.ticker) + (pt.partial_history ? ' ◑' : ''),
      xref: 'x', yref: 'y',
      showarrow: false, xanchor: 'center', yanchor: 'bottom',
      yshift: 10, bgcolor: 'white', bordercolor: '#cccccc', borderpad: 3,
      font: { color: '#111111', size: 11 }, opacity: excluded.has(pt.ticker) ? 0.15 : 0.92,
    }))

    for (const [qx, qy, qtext] of [
      [0.25, 0.75, 'Pure Offense'],
      [0.75, 0.75, 'Two-way Players'],
      [0.25, 0.25, 'Bench'],
      [0.75, 0.25, 'Pure Defense'],
    ]) {
      annotations.push({
        x: qx, y: qy, text: qtext,
        xref: 'paper', yref: 'paper',
        showarrow: false, xanchor: 'center', yanchor: 'middle',
        font: { color: '#7a8a9a', size: 13 }, opacity: 0.65,
      })
    }

    return {
      data,
      layout: {
        height: 540,
        margin: { l: 60, r: 20, t: 40, b: 80 },
        xaxis: { title: { text: 'Defensive Contribution →' }, range: [-0.02, 1.06], dtick: 0.2, tickformat: '.0%', zeroline: false },
        yaxis: { title: { text: 'Offensive Contribution →' }, range: [-0.02, 1.06], dtick: 0.2, tickformat: '.0%', zeroline: false },
        shapes: [
          { type: 'rect', x0: 0, x1: 0.5, y0: 0.5, y1: 1.0, xref: 'x', yref: 'y', layer: 'below', fillcolor: 'rgba(232,188,185,0.20)', line: { width: 0 } },
          { type: 'rect', x0: 0.5, x1: 1.0, y0: 0.5, y1: 1.0, xref: 'x', yref: 'y', layer: 'below', fillcolor: 'rgba(242,218,182,0.22)', line: { width: 0 } },
          { type: 'rect', x0: 0, x1: 0.5, y0: 0, y1: 0.5, xref: 'x', yref: 'y', layer: 'below', fillcolor: 'rgba(173,201,232,0.22)', line: { width: 0 } },
          { type: 'rect', x0: 0.5, x1: 1.0, y0: 0, y1: 0.5, xref: 'x', yref: 'y', layer: 'below', fillcolor: 'rgba(144,198,175,0.18)', line: { width: 0 } },
          { type: 'line', x0: 0.5, x1: 0.5, y0: 0, y1: 1, xref: 'x', yref: 'paper', line: { color: 'rgba(128,128,128,0.30)', dash: 'dot' } },
          { type: 'line', x0: 0, x1: 1, y0: 0.5, y1: 0.5, xref: 'paper', yref: 'y', line: { color: 'rgba(128,128,128,0.30)', dash: 'dot' } },
        ],
        annotations,
        legend: { orientation: 'h', y: -0.22 },
        hovermode: 'closest',
        hoverlabel: { bgcolor: 'white', font: { color: 'black' }, bordercolor: '#cccccc' },
        paper_bgcolor: 'rgba(0,0,0,0)',
        plot_bgcolor: 'rgba(0,0,0,0)',
      },
    }
  })
}
