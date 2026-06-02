import { computed, type Ref } from 'vue'

export function useRetirementChart(bundle: Ref<any>) {
  return computed(() => {
    if (!bundle.value) return { data: [], layout: {} }

    const projection = bundle.value
    const strategy = projection.strategy
    const benchmark = projection.benchmark
    const retirement = projection.retirement
    const inputs = projection.inputs

    const years: number = inputs.years
    const annualContribution: number = inputs.annual_contribution
    const annualWithdrawal: number = retirement.initial_annual_withdrawal
    const inflationRate: number = retirement.inflation_rate

    const stratAccum: number[] = strategy.monthly_values
    const benchAccum: number[] = benchmark.monthly_values
    const MAX_CHART_DEP = 40
    const stratDep = ((strategy.depletion_values ?? []) as number[]).slice(0, MAX_CHART_DEP * 12) as (number | null)[]
    const benchDep = ((benchmark.depletion_values ?? []) as number[]).slice(0, MAX_CHART_DEP * 12) as (number | null)[]

    const totalAccumMonths = stratAccum.length
    const nDep = Math.max(stratDep.length, benchDep.length)

    const lbl = (yr: number) => yr % 1 === 0 ? `Year ${Math.round(yr)}` : `Year ${yr.toFixed(1)}`
    const accumX = Array.from({ length: totalAccumMonths }, (_, m) => lbl(m / 12))
    const depX = Array.from({ length: nDep }, (_, m) => lbl(years + m / 12))
    const fullX = [...accumX.slice(0, -1), ...depX]
    const nTotal = fullX.length
    const retirementLabel = lbl(years)

    const merge = (accum: number[], dep: (number | null)[]): (number | null)[] => {
      const merged: (number | null)[] = [...accum.slice(0, -1), ...dep]
      while (merged.length < nTotal) merged.push(null)
      return merged
    }

    const stratY = merge(stratAccum, stratDep)
    const benchY = merge(benchAccum, benchDep)

    const mc = annualContribution / 12
    const contribRaw = Array.from({ length: totalAccumMonths }, (_, m) => inputs.initial_investment + m * mc)
    const peakContrib = contribRaw[contribRaw.length - 1]
    const contribY: (number | null)[] = [...contribRaw.slice(0, -1), ...Array(nDep).fill(peakContrib)]
    while (contribY.length < nTotal) contribY.push(null)

    const withdrawY: (number | null)[] = Array(totalAccumMonths).fill(null)
    const mw = annualWithdrawal / 12
    let cumW = 0
    for (let m = 1; m < nDep; m++) {
      const infl = inflationRate > 0 ? Math.pow(1 + inflationRate, m / 12) : 1.0
      cumW += mw * infl
      withdrawY.push(cumW)
    }
    while (withdrawY.length < nTotal) withdrawY.push(null)

    const fmt = (v: number) => `$${v.toLocaleString('en-US', { maximumFractionDigits: 0 })}`
    const delta = (ch: number) => ch >= 0 ? `+${fmt(ch)}` : fmt(ch)
    const hoverSeries = (values: (number | null)[], prefix: string): string[] => {
      const out: string[] = []
      let prev = inputs.initial_investment
      for (const v of values) {
        if (v === null) { out.push(''); continue }
        out.push(`${prefix}: ${fmt(v)} (${delta(v - prev)})`)
        prev = v
      }
      return out
    }

    const stratLabel: string = strategy.label
    const benchLabel: string = benchmark.label
    const stratColor = 'hsl(221, 83%, 53%)'
    const benchColor = 'hsl(220, 10%, 25%)'

    const withdrawHover: string[] = []
    let prevW = 0
    for (const v of withdrawY) {
      if (v === null) { withdrawHover.push(''); continue }
      withdrawHover.push(`Withdrawals: ${fmt(v)} (+${fmt(v - prevW)})`)
      prevW = v
    }

    const data = [
      {
        x: fullX, y: stratY, mode: 'lines',
        name: stratLabel.length > 18 ? stratLabel.slice(0, 17) + '…' : stratLabel,
        line: { color: stratColor, width: 2 },
        text: hoverSeries(stratY, `<b>${stratLabel}</b>`), hovertemplate: '%{text}<extra></extra>',
      },
      {
        x: fullX, y: benchY, mode: 'lines', name: benchLabel,
        line: { color: benchColor, width: 2 },
        text: hoverSeries(benchY, `<b>${benchLabel}</b>`), hovertemplate: '%{text}<extra></extra>',
      },
      {
        x: fullX, y: contribY, mode: 'lines', name: 'Contributions',
        line: { color: 'hsl(142, 40%, 50%)', width: 1.5, dash: 'dash' },
        text: hoverSeries(contribY, 'Contributions'), hovertemplate: '%{text}<extra></extra>',
      },
      {
        x: fullX, y: withdrawY, mode: 'lines', name: 'Withdrawals',
        line: { color: 'hsl(0, 40%, 55%)', width: 1.5, dash: 'dot' },
        connectgaps: false,
        text: withdrawHover, hovertemplate: '%{text}<extra></extra>',
      },
    ]

    const lastLabel = fullX[fullX.length - 1] ?? retirementLabel
    const shapes: any[] = [
      {
        type: 'rect', x0: retirementLabel, x1: lastLabel, y0: 0, y1: 1,
        xref: 'x', yref: 'paper', fillcolor: 'rgba(128,128,128,0.06)', line: { width: 0 }, layer: 'below',
      },
      {
        type: 'line', x0: retirementLabel, x1: retirementLabel, y0: 0, y1: 1,
        xref: 'x', yref: 'paper', line: { color: 'rgba(100,100,100,0.25)', width: 1, dash: 'dot' },
      },
    ]
    const annotations: any[] = [
      {
        x: retirementLabel, xref: 'x', y: 1.02, yref: 'paper',
        text: 'Retirement', showarrow: false,
        font: { size: 10, color: 'rgba(100,100,100,0.5)' }, xanchor: 'center',
      },
    ]

    for (const [depleted, runwayYrs, color] of [
      [retirement.strategy_depleted, retirement.strategy_runway_years, stratColor],
      [retirement.benchmark_depleted, retirement.benchmark_runway_years, benchColor],
    ] as [boolean, number, string][]) {
      if (depleted && runwayYrs <= MAX_CHART_DEP) {
        const depMo = Math.min(Math.round(runwayYrs * 12), nDep - 1)
        const depXLabel = depMo < depX.length ? depX[depMo] : lastLabel
        annotations.push({
          x: depXLabel, xref: 'x', y: 0.02, yref: 'paper',
          text: `Yr ${(years + runwayYrs).toFixed(1)}`,
          showarrow: true, arrowhead: 2, arrowcolor: color, arrowwidth: 1.5,
          font: { size: 9, color }, xanchor: 'center', yanchor: 'bottom',
          bgcolor: 'rgba(255,255,255,0.8)', bordercolor: color, borderwidth: 1, borderpad: 3,
        })
      }
    }

    const totalYrs = years + MAX_CHART_DEP
    const step = totalYrs > 40 ? 5 : (totalYrs > 30 ? 4 : 2)
    const fullXSet = new Set(fullX)
    const tickValsX: string[] = []
    const tickTextX: string[] = []
    for (let i = 0; i * step <= totalYrs; i++) {
      const lv = `Year ${i * step}`
      if (fullXSet.has(lv)) { tickValsX.push(lv); tickTextX.push(`Yr ${i * step}`) }
    }

    return {
      data,
      layout: {
        xaxis: { title: { text: 'Year' }, showgrid: false, zeroline: false, fixedrange: true, tickvals: tickValsX, ticktext: tickTextX },
        yaxis: {
          title: { text: "Portfolio Value (000's)", font: { size: 11 }, standoff: 15 },
          type: 'log',
          tickvals: [1e3, 2e3, 3e3, 5e3, 1e4, 2e4, 5e4, 1e5, 2e5, 5e5, 1e6, 2e6, 5e6, 1e7],
          ticktext: ['$1', '$2', '$3', '$5', '$10', '$20', '$50', '$100', '$200', '$500', '$1,000', '$2,000', '$5,000', '$10,000'],
          showgrid: true, gridcolor: 'rgba(200,200,200,0.3)', exponentformat: 'none', fixedrange: true,
        },
        hovermode: 'x',
        legend: { orientation: 'h', y: -0.22, x: 0.5, xanchor: 'center', font: { size: 9 }, tracegroupgap: 10 },
        plot_bgcolor: 'rgba(0,0,0,0)', paper_bgcolor: 'rgba(0,0,0,0)',
        font: { size: 12 }, margin: { l: 80, r: 20, t: 10, b: 60 },
        shapes, annotations,
      },
    }
  })
}
