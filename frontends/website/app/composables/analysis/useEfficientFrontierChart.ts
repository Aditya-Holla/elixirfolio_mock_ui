import { computed, ref, type Ref } from 'vue'
import { CLUSTER_COLORS, CLUSTER_SYMBOLS, clusterIndex, allocationHtml } from './_shared'

export function useEfficientFrontierChart(bundle: Ref<any>, excludedPlayers: Ref<string[]> = ref([])) {
  return computed(() => {
    if (!bundle.value) return { data: [], layout: {} }
    const b = bundle.value
    const ppy: number = b.diagnostics?.periods_per_year ?? 12
    const frontier: any[] = b.frontier ?? []
    const players: any[] = b.players ?? []
    const displayName = (name: string) => name.length > 10 ? name.slice(0, 10) + '…' : name
    const excluded = new Set(excludedPlayers.value)

    const byCluster = new Map<string, any[]>()
    for (const p of players) {
      const k = p.cluster_label as string
      if (!byCluster.has(k)) byCluster.set(k, [])
      byCluster.get(k)!.push(p)
    }
    const sortedClusters = [...byCluster.entries()].sort(([a], [c]) => clusterIndex(a) - clusterIndex(c))

    const data: any[] = [
      {
        x: frontier.map(p => p.risk),
        y: frontier.map(p => p.return),
        mode: 'lines',
        line: { shape: 'spline', width: 2, color: '#4f81bd' },
        name: 'Efficient Frontier',
        hoverinfo: 'none',
      },
      {
        x: frontier.map(p => p.risk),
        y: frontier.map(p => p.return),
        mode: 'markers',
        marker: { size: 18, color: 'rgba(0,0,0,0)' },
        customdata: frontier.map(p => allocationHtml(p.weights ?? {})),
        hovertemplate: '%{customdata}<extra></extra>',
        showlegend: false,
      },
      ...sortedClusters.map(([lbl, rows]) => {
        const cidx = clusterIndex(lbl)
        return {
          x: rows.map((p: any) => p.volatility * Math.sqrt(ppy)),
          y: rows.map((p: any) => p.mean_return * ppy),
          text: rows.map((p: any) => displayName(p.ticker) + (p.partial_history ? ' ◑' : '')),
          mode: 'markers',
          name: lbl,
          marker: {
            size: rows.map((p: any) => 8 + (p.mvp_score / 100) * 18),
            color: CLUSTER_COLORS[cidx % CLUSTER_COLORS.length],
            symbol: CLUSTER_SYMBOLS[cidx % CLUSTER_SYMBOLS.length],
            line: { width: 1, color: 'white' },
            opacity: rows.map((p: any) => excluded.has(p.ticker) ? 0.15 : 1),
          },
          customdata: rows.map((p: any) => [
            p.mean_return * ppy,
            p.volatility * Math.sqrt(ppy),
            Math.round((p.confidence ?? 1) * 100),
            p.cluster_label,
            p.mvp_score,
            p.ticker + (p.partial_history ? ' ◑' : ''),
          ]),
          hovertemplate:
            '<b>%{customdata[5]}</b><br>' +
            'Expected Return: %{customdata[0]:.1%}<br>' +
            'Risk: %{customdata[1]:.1%}<br>' +
            'Coverage: %{customdata[2]:.0f}%<br>' +
            'Cluster: %{customdata[3]}<br>' +
            'MVP Score: %{customdata[4]:.0f}<extra></extra>',
          hoverlabel: { bgcolor: 'white', font: { color: 'black' }, bordercolor: '#cccccc' },
        }
      }),
      ...(b.portfolio_actuals
        ? (() => {
            const actuals = Object.values(b.portfolio_actuals as Record<string, any>)
              .sort((a: any, c: any) => a.risk - c.risk)
            return [{
              x: actuals.map((p: any) => p.risk),
              y: actuals.map((p: any) => p.return),
              text: actuals.map((p: any) => p.label),
              mode: 'markers+text',
              name: 'Current Portfolios',
              textposition: 'top center',
              marker: { symbol: 'diamond', size: 14, color: '#f39c12', line: { width: 1, color: 'white' } },
              hovertemplate: '<b>%{text}</b><br>Ann. Vol: %{x:.1%}<br>Ann. Return: %{y:.1%}<extra></extra>',
            }]
          })()
        : []),
    ]

    const annotations = players.map((p: any) => ({
      x: p.volatility * Math.sqrt(ppy),
      y: p.mean_return * ppy,
      text: displayName(p.ticker) + (p.partial_history ? ' ◑' : ''),
      xref: 'x', yref: 'y',
      showarrow: false, xanchor: 'center', yanchor: 'bottom',
      yshift: 10, bgcolor: 'white', bordercolor: '#cccccc', borderpad: 3,
      font: { color: '#111111', size: 11 }, opacity: excluded.has(p.ticker) ? 0.15 : 0.92,
    }))

    return {
      data,
      layout: {
        height: 500,
        margin: { l: 60, r: 20, t: 40, b: 80 },
        xaxis: { title: { text: 'Risk (annualized σ)' }, tickformat: '.0%' },
        yaxis: { title: { text: 'Expected Return (annualized, arithmetic)' }, tickformat: '.0%' },
        legend: { orientation: 'h', y: -0.25 },
        hovermode: 'closest',
        hoverlabel: { bgcolor: 'white', font: { color: 'black' }, bordercolor: '#cccccc' },
        paper_bgcolor: 'rgba(0,0,0,0)',
        plot_bgcolor: 'rgba(0,0,0,0)',
        annotations,
      },
    }
  })
}
