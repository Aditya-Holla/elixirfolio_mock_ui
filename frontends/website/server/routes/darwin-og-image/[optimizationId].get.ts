import https from 'node:https'
import http from 'node:http'
import { getFontDir } from '../../utils/ogFonts'

const PORTFOLIO_PRIORITY = ['moderate', 'aggressive', 'conservative', 'growth', 'very-aggressive']

function escapeHtml(str: string): string {
  return str.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
}

// ─── Internal API ────────────────────────────────────────────────────────────

type PlotlyY = number[] | { dtype: string, bdata: string }

interface PlotlyTrace {
  name?: string
  x?: string[]
  y?: PlotlyY
}

function decodeY(y: PlotlyY | undefined): number[] {
  if (!y) return []
  if (Array.isArray(y)) return y
  const buf = Buffer.from(y.bdata, 'base64')
  const result: number[] = []
  for (let i = 0; i < buf.length; i += 8) result.push(buf.readDoubleLE(i))
  return result
}

interface OptimizationResponse {
  darwin_state?: { configuration?: { risk_levels?: string[] } }
}

interface PlayerAnalysisResponse {
  data?: {
    plot_data?: string
    portfolio_metrics?: string
  }
}

function fetchGet(url: string, publicHost: string): Promise<OptimizationResponse> {
  return new Promise((resolve, reject) => {
    const parsedUrl = new URL(url)
    const options = {
      hostname: parsedUrl.hostname,
      path: parsedUrl.pathname + parsedUrl.search,
      headers: { Accept: 'application/json', Host: publicHost },
      rejectUnauthorized: false,
    }
    const requester = parsedUrl.protocol === 'https:' ? https : http
    requester.get(options, (res) => {
      let data = ''
      res.on('data', chunk => data += chunk)
      res.on('end', () => {
        try {
          resolve(JSON.parse(data))
        }
        catch { reject(new Error('Invalid JSON')) }
      })
    }).on('error', reject)
  })
}

function fetchPost(url: string, body: object, publicHost: string): Promise<PlayerAnalysisResponse> {
  return new Promise((resolve, reject) => {
    const parsedUrl = new URL(url)
    const bodyStr = JSON.stringify(body)
    const options = {
      hostname: parsedUrl.hostname,
      path: parsedUrl.pathname + parsedUrl.search,
      method: 'POST',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'Content-Length': Buffer.byteLength(bodyStr),
        'Host': publicHost,
      },
      rejectUnauthorized: false,
    }
    const requester = parsedUrl.protocol === 'https:' ? https : http
    const req = requester.request(options, (res) => {
      let data = ''
      res.on('data', chunk => data += chunk)
      res.on('end', () => {
        if (res.statusCode && res.statusCode >= 400) {
          reject(new Error(`HTTP ${res.statusCode}`))
          return
        }
        try {
          resolve(JSON.parse(data))
        }
        catch {
          reject(new Error('Invalid JSON'))
        }
      })
    })
    req.on('error', reject)
    req.write(bodyStr)
    req.end()
  })
}

// ─── Colors ───────────────────────────────────────────────────────────────────

const RISK_COLORS: Record<string, string> = {
  'moderate': '#3b82f6',
  'aggressive': '#f97316',
  'conservative': '#16a34a',
  'growth': '#8b5cf6',
  'very-aggressive': '#ef4444',
}

function riskColor(risk: string): string {
  return RISK_COLORS[risk] ?? '#64748b'
}

// ─── Trace picking ────────────────────────────────────────────────────────────

interface PortfolioLine {
  y: number[]
  label: string
  color: string
}

interface PickedTraces {
  portfolios: PortfolioLine[]
  x: string[]
  benchmark: { y: number[], label: string } | null
}

function pickTraces(traces: PlotlyTrace[]): PickedTraces | null {
  const isValid = (t: PlotlyTrace) => {
    const yLen = Array.isArray(t.y) ? t.y.length : (t.y ? 1 : 0)
    return yLen > 0 && !(t.name || '').toLowerCase().includes('drawdown')
  }

  const portfolioRaws = traces.filter(t =>
    isValid(t) && (t.name || '').toLowerCase().startsWith('portfolio:'),
  )
  if (portfolioRaws.length === 0) return null

  // Order by PORTFOLIO_PRIORITY so colors are consistent
  const ordered = [
    ...PORTFOLIO_PRIORITY.map(risk => portfolioRaws.find(t => (t.name || '').toLowerCase().includes(risk))).filter(Boolean),
    ...portfolioRaws.filter(t => !PORTFOLIO_PRIORITY.some(r => (t.name || '').toLowerCase().includes(r))),
  ] as PlotlyTrace[]

  const portfolios: PortfolioLine[] = ordered.map((t) => {
    const risk = PORTFOLIO_PRIORITY.find(r => (t.name || '').toLowerCase().includes(r)) ?? 'default'
    const label = (t.name || '').replace(/^Portfolio:\s*/i, '').trim()
    return { y: decodeY(t.y), label, color: riskColor(risk) }
  })

  const benchmarkRaw = traces.find(t => isValid(t) && (t.name || '').toLowerCase().startsWith('player:')) ?? null
  const benchmarkLabel = benchmarkRaw ? (benchmarkRaw.name || '').replace(/^Player:\s*/i, '').trim() : ''

  return {
    portfolios,
    x: ordered[0]?.x ?? [],
    benchmark: benchmarkRaw ? { y: decodeY(benchmarkRaw.y), label: benchmarkLabel } : null,
  }
}

// ─── SVG helpers ─────────────────────────────────────────────────────────────

function smoothLinePath(ps: [number, number][]): string {
  if (ps.length < 2) return ''
  if (ps.length === 2) return `M ${ps[0][0].toFixed(1)},${ps[0][1].toFixed(1)} L ${ps[1][0].toFixed(1)},${ps[1][1].toFixed(1)}`
  const t = 0.5
  let d = `M ${ps[0][0].toFixed(1)},${ps[0][1].toFixed(1)}`
  for (let i = 0; i < ps.length - 1; i++) {
    const p0 = ps[Math.max(0, i - 1)]
    const p1 = ps[i]
    const p2 = ps[i + 1]
    const p3 = ps[Math.min(ps.length - 1, i + 2)]
    const cp1x = p1[0] + (p2[0] - p0[0]) * t
    const cp1y = p1[1] + (p2[1] - p0[1]) * t
    const cp2x = p2[0] - (p3[0] - p1[0]) * t
    const cp2y = p2[1] - (p3[1] - p1[1]) * t
    d += ` C ${cp1x.toFixed(1)},${cp1y.toFixed(1)} ${cp2x.toFixed(1)},${cp2y.toFixed(1)} ${p2[0].toFixed(1)},${p2[1].toFixed(1)}`
  }
  return d
}

// ─── SVG sparkline ────────────────────────────────────────────────────────────

function buildSvg(
  xValues: string[],
  portfolios: PortfolioLine[],
  benchmark: { y: number[], label: string } | null,
  allMetrics: Record<string, Record<string, number>> | null,
): string {
  const W = 1200
  const H = 630

  // Chart occupies the right ~55% of the canvas
  const CL = 510 // chart left edge
  const CT = 28
  const CB = 408
  const CR = W - 36 // right margin so endpoint dots don't clip
  const CW = CR - CL
  const CH = CB - CT

  // ── Sampling ────────────────────────────────────────────────────────────────
  const MAX_PTS = 120
  const step = Math.max(1, Math.floor(xValues.length / MAX_PTS))
  const sx = xValues.filter((_, i) => i % step === 0)

  const sampledPortfolios = portfolios.map(p => ({
    ...p,
    sy: p.y.filter((_, i) => i % step === 0),
  }))
  const sbench = benchmark ? benchmark.y.filter((_, i) => i % step === 0) : null

  const allY = [...sampledPortfolios.flatMap(p => p.sy), ...(sbench ?? [])]
  const minY = Math.min(...allY)
  const maxY = Math.max(...allY)
  const range = maxY - minY || 1
  const n = sampledPortfolios[0]?.sy.length ?? 0

  const nx = (i: number) => CL + (i / (n - 1)) * CW
  const ny = (v: number) => CT + (1 - (v - minY) / range) * CH

  const portfolioPaths = sampledPortfolios.map((p) => {
    const pts: [number, number][] = p.sy.map((v, i) => [nx(i), ny(v)])
    return { path: smoothLinePath(pts), firstPt: pts[0], lastPt: pts[pts.length - 1], color: p.color, label: p.label }
  })

  const benchPts: [number, number][] = sbench ? sbench.map((v, i) => [nx(i), ny(v)]) : []
  const benchPath = smoothLinePath(benchPts)
  const benchLastPt = benchPts[benchPts.length - 1]

  // ── Metrics section ─────────────────────────────────────────────────────────
  const METRICS_Y = 425
  const COL_W = W / 3 // 400px each column

  // Icon circle helpers — smaller radius so icon sits on same row as label
  const cagrIcon = (cx: number, cy: number) =>
    `<circle cx="${cx}" cy="${cy}" r="22" fill="none" stroke="#16a34a" stroke-width="2"/>`
    + `<path d="M${cx - 9},${cy + 5} L${cx},${cy - 1} L${cx + 9},${cy - 7}" fill="none" stroke="#16a34a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>`
    + `<polyline points="${cx + 4},${cy - 10} ${cx + 9},${cy - 7} ${cx + 6},${cy - 2}" fill="none" stroke="#16a34a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>`

  const sharpeIcon = (cx: number, cy: number) =>
    `<circle cx="${cx}" cy="${cy}" r="22" fill="none" stroke="#3b82f6" stroke-width="2"/>`
    + `<rect x="${cx - 9}" y="${cy - 1}" width="5" height="9" rx="1" fill="#3b82f6"/>`
    + `<rect x="${cx - 2.5}" y="${cy - 10}" width="5" height="18" rx="1" fill="#3b82f6"/>`
    + `<rect x="${cx + 4}" y="${cy - 5}" width="5" height="13" rx="1" fill="#3b82f6"/>`

  const maxDDIcon = (cx: number, cy: number) =>
    `<circle cx="${cx}" cy="${cy}" r="22" fill="none" stroke="#ef4444" stroke-width="2"/>`
    + `<path d="M${cx - 9},${cy - 5} L${cx},${cy + 1} L${cx + 9},${cy + 7}" fill="none" stroke="#ef4444" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>`
    + `<polyline points="${cx + 4},${cy + 10} ${cx + 9},${cy + 7} ${cx + 6},${cy + 2}" fill="none" stroke="#ef4444" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>`

  const metricDefs = [
    {
      key: 'cagr',
      label: 'CAGR',
      subtitle: 'Annualized Return',
      accent: '#16a34a',
      icon: cagrIcon,
      format: (v: number) => `${v >= 0 ? '+' : ''}${(v * 100).toFixed(1)}%`,
      invert: false,
    },
    {
      key: 'sharpe_ratio',
      label: 'SHARPE RATIO',
      subtitle: 'Risk Adjusted Returns',
      accent: '#2563eb',
      icon: sharpeIcon,
      format: (v: number) => v.toFixed(2),
      invert: false,
    },
    {
      key: 'max_draw_down',
      label: 'PEAK MONTHLY DD',
      subtitle: 'Lower Is Better',
      accent: '#ef4444',
      icon: maxDDIcon,
      format: (v: number) => `${(v * 100).toFixed(1)}%`,
      invert: true,
    },
  ]

  const portfolioKeys = allMetrics
    ? PORTFOLIO_PRIORITY.filter(k => k in allMetrics)
    : []

  // Icon on same row as label; value on its own row below with bigger font
  const ICX = 44 // icon center x from column start
  const LABEL_X = 76 // label text x from column start
  const LABEL_Y = METRICS_Y + 54
  const ICY = LABEL_Y - 8
  const VALUE_X = 44
  const VALUE_Y = METRICS_Y + 122
  const SUB_Y = METRICS_Y + 166

  let metricsSvg = ''
  if (allMetrics && portfolioKeys.length > 0) {
    metricDefs.forEach(({ key, label, subtitle, accent, icon, format, invert }, colIdx) => {
      const colStart = colIdx * COL_W
      const rawVals = portfolioKeys
        .map(k => (allMetrics[k]?.[key] ?? null) as number | null)
        .filter((v): v is number => v !== null)
      if (rawVals.length === 0) return

      const sortedVals = [...rawVals].sort((a, b) => a - b)
      const minVal = sortedVals[0]
      const maxVal = sortedVals[sortedVals.length - 1]
      const [displayMin, displayMax] = invert ? [maxVal, minVal] : [minVal, maxVal]
      const rangeText = minVal === maxVal
        ? escapeHtml(format(minVal))
        : `${escapeHtml(format(displayMin))} – ${escapeHtml(format(displayMax))}`

      metricsSvg += icon(colStart + ICX, ICY)
      metricsSvg += `<text x="${colStart + LABEL_X}" y="${LABEL_Y}" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="13" font-weight="700" letter-spacing="2" fill="#1e293b">${escapeHtml(label)}</text>`
      metricsSvg += `<text x="${colStart + VALUE_X}" y="${VALUE_Y}" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="48" font-weight="700" fill="${accent}">${rangeText}</text>`
      metricsSvg += `<text x="${colStart + VALUE_X}" y="${SUB_Y}" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="13" fill="#94a3b8">${escapeHtml(subtitle)}</text>`
    })
  }

  // Area fill paths: line path + close along bottom
  const areaPaths = portfolioPaths.map((p, i) => {
    if (!p.path || !p.firstPt || !p.lastPt) return ''
    const closePath = ` L ${p.lastPt[0].toFixed(1)},${CB} L ${p.firstPt[0].toFixed(1)},${CB} Z`
    return `<path d="${p.path}${closePath}" fill="url(#areaGrad${i})" clip-path="url(#chartClip)"/>`
  })

  const startYear = sx[0]?.slice(0, 4) ?? ''
  const endYear = sx[sx.length - 1]?.slice(0, 4) ?? ''
  const gridYs = [0.25, 0.5, 0.75].map(t => CT + t * CH)

  return `<svg xmlns="http://www.w3.org/2000/svg" width="${W}" height="${H}" viewBox="0 0 ${W} ${H}">
  <defs>
    <clipPath id="chartClip">
      <rect x="${CL}" y="${CT - 4}" width="${CW + 4}" height="${CH + 8}"/>
    </clipPath>
    ${portfolioPaths.map((p, i) => `<linearGradient id="areaGrad${i}" x1="0" y1="${CT}" x2="0" y2="${CB}" gradientUnits="userSpaceOnUse">
      <stop offset="0%" stop-color="${p.color}" stop-opacity="0.18"/>
      <stop offset="100%" stop-color="${p.color}" stop-opacity="0"/>
    </linearGradient>`).join('\n    ')}
  </defs>

  <!-- Background -->
  <rect width="${W}" height="${H}" fill="#ffffff"/>

  <!-- Top accent bar -->
  <rect x="0" y="0" width="${W}" height="5" fill="#41608b"/>

  <!-- Left accent stripe -->
  <rect x="0" y="5" width="5" height="${METRICS_Y - 5}" fill="#41608b" opacity="0.12"/>

  <!-- Brand -->
  <text x="22" y="34" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="12" font-weight="700" letter-spacing="1"><tspan fill="#41608b">myStock</tspan><tspan fill="#fcaa1e">DNA</tspan></text>

  <!-- Headline -->
  <text x="22" y="188" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="96" font-weight="700" fill="#fcaa1e">WINNING</text>
  <text x="22" y="280" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="64" font-weight="700" fill="#41608b">BY NOT LOSING</text>
  <text x="22" y="320" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="16" fill="#94a3b8">Risk managed. Backtested. Built to win.</text>

  <!-- Chart: subtle grid lines -->
  ${gridYs.map(y => `<line x1="${CL}" y1="${y.toFixed(1)}" x2="${CR}" y2="${y.toFixed(1)}" stroke="#f1f5f9" stroke-width="1"/>`).join('\n  ')}

  <!-- Chart: baseline -->
  <line x1="${CL}" y1="${CB}" x2="${CR}" y2="${CB}" stroke="#e2e8f0" stroke-width="1"/>

  <!-- Area fills (behind lines) -->
  ${areaPaths.join('\n  ')}

  <!-- Chart lines -->
  ${benchPath ? `<path d="${benchPath}" fill="none" stroke="#cbd5e1" stroke-width="1.5" stroke-dasharray="6 4" stroke-linecap="round" clip-path="url(#chartClip)"/>` : ''}
  ${portfolioPaths.map(p => p.path ? `<path d="${p.path}" fill="none" stroke="${p.color}" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" clip-path="url(#chartClip)"/>` : '').join('\n  ')}
  ${portfolioPaths.map(p => p.lastPt ? `<circle cx="${p.lastPt[0].toFixed(1)}" cy="${p.lastPt[1].toFixed(1)}" r="5" fill="${p.color}" stroke="#ffffff" stroke-width="2.5"/>` : '').join('\n  ')}
  ${benchLastPt ? `<circle cx="${benchLastPt[0].toFixed(1)}" cy="${benchLastPt[1].toFixed(1)}" r="4" fill="#94a3b8" stroke="#ffffff" stroke-width="2"/>` : ''}

  <!-- Year labels -->
  ${startYear ? `<text x="${CL}" y="${CB + 18}" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="12" fill="#cbd5e1">${startYear}</text>` : ''}
  ${endYear ? `<text x="${CR}" y="${CB + 18}" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="12" fill="#cbd5e1" text-anchor="end">${endYear}</text>` : ''}

  <!-- Metrics section background -->
  <rect x="0" y="${METRICS_Y}" width="${W}" height="${H - METRICS_Y}" fill="#f8fafc"/>
  <line x1="0" y1="${METRICS_Y}" x2="${W}" y2="${METRICS_Y}" stroke="#e2e8f0" stroke-width="1"/>
  <line x1="${COL_W}" y1="${METRICS_Y + 20}" x2="${COL_W}" y2="${H - 20}" stroke="#e2e8f0" stroke-width="1"/>
  <line x1="${COL_W * 2}" y1="${METRICS_Y + 20}" x2="${COL_W * 2}" y2="${H - 20}" stroke="#e2e8f0" stroke-width="1"/>

  ${metricsSvg}
</svg>`
}

// ─── Fallback SVG (no chart data) ────────────────────────────────────────────

function buildFallbackSvg(metricsLine = ''): string {
  const W = 1200
  const H = 630
  const PL = 72

  return `<svg xmlns="http://www.w3.org/2000/svg" width="${W}" height="${H}" viewBox="0 0 ${W} ${H}">
  <rect width="${W}" height="${H}" fill="#ffffff"/>
  <rect x="0" y="0" width="${W}" height="5" fill="#41608b"/>
  <text x="${PL}" y="36" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="16" font-weight="700"><tspan fill="#41608b">myStock</tspan><tspan fill="#fcaa1e">DNA</tspan></text>
  <text x="${PL}" y="278" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="72" font-weight="700" fill="#fcaa1e">WINNING</text>
  <text x="${PL}" y="352" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="52" font-weight="700" fill="#41608b">BY NOT LOSING</text>
  ${metricsLine ? `<text x="${PL}" y="410" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="22" fill="#41608b">${metricsLine}</text>` : ''}
  <text x="${PL}" y="${H - 22}" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="12" fill="#cbd5e1">Hypothetical performance · Past performance is not indicative of future results</text>
</svg>`
}

// ─── In-memory cache (defineCachedEventHandler can't handle binary Buffer) ────

const _pngCache = new Map<string, { png: Buffer, ts: number }>()
const CACHE_TTL = 60 * 60 * 1000

// ─── Handler ──────────────────────────────────────────────────────────────────

export default defineEventHandler(async (event) => {
  const optimizationId = event.context.params?.optimizationId
  if (!optimizationId) {
    throw createError({ statusCode: 400, statusMessage: 'Missing optimizationId' })
  }

  const hit = _pngCache.get(optimizationId)
  if (hit && Date.now() - hit.ts < CACHE_TTL) {
    setHeader(event, 'Content-Type', 'image/png')
    setHeader(event, 'Cache-Control', 'public, max-age=86400')
    return hit.png
  }

  const publicHost = process.env.NUXT_PUBLIC_APP_DOMAIN ?? ''
  const baseUrl = process.env.APP_ENV === 'production' ? `https://${publicHost}` : 'https://nginx'

  let svgStr = ''

  try {
    const optResult = await fetchGet(`${baseUrl}/api/optimize/darwin-v5?optimization_id=${encodeURIComponent(optimizationId)}`, publicHost)
    const riskLevels = optResult.darwin_state?.configuration?.risk_levels ?? PORTFOLIO_PRIORITY

    const result = await fetchPost(
      `${baseUrl}/api/optimize/darwin-v5/player-analysis`,
      {
        optimization_id: optimizationId,
        chart_type: 'timeline',
        analysis_type: 'performance',
        risk_levels: riskLevels,
        period: null,
        indicators: [],
      },
      publicHost,
    )

    const plotData: { data?: PlotlyTrace[] } = JSON.parse(result.data?.plot_data ?? 'null') || {}
    const metrics: Record<string, Record<string, number>> = JSON.parse(result.data?.portfolio_metrics ?? 'null') || {}

    const picked = pickTraces(plotData.data ?? [])
    if (picked && picked.portfolios.length > 0 && picked.x.length) {
      svgStr = buildSvg(picked.x, picked.portfolios, picked.benchmark, Object.keys(metrics).length ? metrics : null)
    }
    else {
      const firstKey = PORTFOLIO_PRIORITY.find(k => k in metrics) ?? Object.keys(metrics)[0]
      const m = firstKey ? metrics[firstKey] : null
      const metricsLine = m
        ? [
            m.cagr != null && `CAGR ${(m.cagr * 100).toFixed(1)}%`,
            m.sharpe_ratio != null && `Sharpe ${m.sharpe_ratio.toFixed(2)}`,
            m.max_draw_down != null && `Max DD ${(m.max_draw_down * 100).toFixed(1)}%`,
          ].filter(Boolean).join('  ·  ')
        : ''
      svgStr = buildFallbackSvg(metricsLine)
    }
  }
  catch (err) {
    console.error(err)
    svgStr = buildFallbackSvg()
  }

  // Convert SVG → PNG
  const fontDir = await getFontDir()
  const { Resvg } = await import('@resvg/resvg-js')
  const resvg = new Resvg(svgStr, {
    fitTo: { mode: 'width', value: 1200 },
    font: {
      loadSystemFonts: false,
      fontDirs: [fontDir],
    },
  })
  const png = resvg.render().asPng()

  _pngCache.set(optimizationId, { png, ts: Date.now() })

  setHeader(event, 'Content-Type', 'image/png')
  setHeader(event, 'Cache-Control', 'public, max-age=86400')
  return png
})
