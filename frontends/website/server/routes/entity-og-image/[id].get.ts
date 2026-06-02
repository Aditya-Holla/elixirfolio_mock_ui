import https from 'node:https'
import http from 'node:http'
import { escapeHtml } from '../../utils/darwinOg'
import { getFontDir } from '../../utils/ogFonts'

// ─── MTE fetch ───────────────────────────────────────────────────────────────

interface PerformancePoint {
  date: string
  performance: number
}

interface PerformancesResponse {
  data?: PerformancePoint[]
}

function fetchMte<T>(url: string, token: string): Promise<T> {
  return new Promise((resolve, reject) => {
    const parsedUrl = new URL(url)
    const options = {
      hostname: parsedUrl.hostname,
      path: parsedUrl.pathname + parsedUrl.search,
      headers: {
        'Accept': 'application/json',
        'Authorization': `Bearer ${token}`,
      },
      rejectUnauthorized: false,
    }
    const requester = parsedUrl.protocol === 'https:' ? https : http
    requester.get(options, (res) => {
      let data = ''
      res.on('data', chunk => data += chunk)
      res.on('end', () => {
        if (res.statusCode && res.statusCode >= 400) {
          reject(new Error(`HTTP ${res.statusCode}`))
          return
        }
        try { resolve(JSON.parse(data)) }
        catch { reject(new Error('Invalid JSON')) }
      })
    }).on('error', reject)
  })
}

// ─── Metrics ─────────────────────────────────────────────────────────────────

interface Metrics {
  cagr: number
  sharpe: number
  maxDD: number
}

function computeRevenues(points: PerformancePoint[]): number[] {
  let prev = 1
  const revenues: number[] = []
  for (const p of points) {
    prev = prev * (1 + p.performance / 100)
    revenues.push(prev)
  }
  return revenues
}

function computeMetrics(points: PerformancePoint[]): { revenues: number[], metrics: Metrics } | null {
  if (points.length < 2) return null

  let prev = 1
  let runningMax = 1
  let maxDD = 0
  const revenues: number[] = []
  const returns: number[] = []

  for (const p of points) {
    const curr = prev * (1 + p.performance / 100)
    revenues.push(curr)
    returns.push(p.performance)
    if (curr > runningMax) runningMax = curr
    const dd = (runningMax - curr) / runningMax
    if (dd > maxDD) maxDD = dd
    prev = curr
  }

  const n = points.length
  const noOfYears = n / 12
  const last = revenues[revenues.length - 1]
  const cagr = (Math.pow(last, 1 / noOfYears) - 1) * 100

  const mean = returns.reduce((s, v) => s + v, 0) / n
  const variance = returns.reduce((s, v) => s + (v - mean) ** 2, 0) / n
  const stdDev = Math.sqrt(variance) * Math.sqrt(12)
  const sharpe = stdDev > 0 ? cagr / stdDev : 0

  return { revenues, metrics: { cagr, sharpe, maxDD } }
}

// ─── SVG helpers ─────────────────────────────────────────────────────────────

function smoothLinePath(ps: [number, number][]): string {
  if (ps.length < 2) return ''
  if (ps.length === 2)
    return `M ${ps[0][0].toFixed(1)},${ps[0][1].toFixed(1)} L ${ps[1][0].toFixed(1)},${ps[1][1].toFixed(1)}`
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

// ─── SVG builder ─────────────────────────────────────────────────────────────

const LINE_COLOR = '#3b82f6'

function buildSvg(revenues: number[], dates: string[], metrics: Metrics, benchRevenues: number[] | null): string {
  const W = 1200
  const H = 630

  const CL = 510
  const CT = 28
  const CB = 408
  const CR = W - 36
  const CW = CR - CL
  const CH = CB - CT

  const MAX_PTS = 120
  const step = Math.max(1, Math.floor(revenues.length / MAX_PTS))
  const sy = revenues.filter((_, i) => i % step === 0)
  const sx = dates.filter((_, i) => i % step === 0)
  const n = sy.length

  const sbench = benchRevenues
    ? benchRevenues.filter((_, i) => i % Math.max(1, Math.floor(benchRevenues.length / MAX_PTS)) === 0)
    : null

  // shared y range includes both series so they share the same scale
  const allY = [...sy, ...(sbench ?? [])]
  const minY = Math.min(...allY)
  const maxY = Math.max(...allY)
  const range = maxY - minY || 1

  const nx = (i: number, total: number) => CL + (i / (total - 1)) * CW
  const ny = (v: number) => CT + (1 - (v - minY) / range) * CH

  const pts: [number, number][] = sy.map((v, i) => [nx(i, n), ny(v)])
  const linePath = smoothLinePath(pts)
  const firstPt = pts[0]
  const lastPt = pts[pts.length - 1]
  const areaClose = ` L ${lastPt[0].toFixed(1)},${CB} L ${firstPt[0].toFixed(1)},${CB} Z`

  const bPts: [number, number][] = sbench
    ? sbench.map((v, i) => [nx(i, sbench.length), ny(v)])
    : []
  const benchPath = smoothLinePath(bPts)
  const benchLastPt = bPts[bPts.length - 1]

  const startYear = sx[0]?.slice(0, 4) ?? ''
  const endYear = sx[sx.length - 1]?.slice(0, 4) ?? ''
  const gridYs = [0.25, 0.5, 0.75].map(t => CT + t * CH)

  const METRICS_Y = 425
  const COL_W = W / 3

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

  const ICX = 44
  const LABEL_X = 76
  const LABEL_Y = METRICS_Y + 54
  const ICY = LABEL_Y - 8
  const VALUE_X = 44
  const VALUE_Y = METRICS_Y + 122
  const SUB_Y = METRICS_Y + 166

  const metricDefs = [
    { icon: cagrIcon, label: 'CAGR', subtitle: 'Annualized Return', accent: '#16a34a', value: escapeHtml(`${metrics.cagr >= 0 ? '+' : ''}${metrics.cagr.toFixed(1)}%`) },
    { icon: sharpeIcon, label: 'SHARPE RATIO', subtitle: 'Risk Adjusted Returns', accent: '#2563eb', value: escapeHtml(metrics.sharpe.toFixed(2)) },
    { icon: maxDDIcon, label: 'PEAK MONTHLY DD', subtitle: 'Lower Is Better', accent: '#ef4444', value: escapeHtml(`-${(metrics.maxDD * 100).toFixed(1)}%`) },
  ]

  const metricsSvg = metricDefs.map(({ icon, label, subtitle, accent, value }, i) => {
    const colStart = i * COL_W
    return icon(colStart + ICX, ICY)
      + `<text x="${colStart + LABEL_X}" y="${LABEL_Y}" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="13" font-weight="700" letter-spacing="2" fill="#1e293b">${label}</text>`
      + `<text x="${colStart + VALUE_X}" y="${VALUE_Y}" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="48" font-weight="700" fill="${accent}">${value}</text>`
      + `<text x="${colStart + VALUE_X}" y="${SUB_Y}" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="13" fill="#94a3b8">${subtitle}</text>`
  }).join('\n  ')

  return `<svg xmlns="http://www.w3.org/2000/svg" width="${W}" height="${H}" viewBox="0 0 ${W} ${H}">
  <defs>
    <clipPath id="chartClip">
      <rect x="${CL}" y="${CT - 4}" width="${CW + 4}" height="${CH + 8}"/>
    </clipPath>
    <linearGradient id="areaGrad" x1="0" y1="${CT}" x2="0" y2="${CB}" gradientUnits="userSpaceOnUse">
      <stop offset="0%" stop-color="${LINE_COLOR}" stop-opacity="0.18"/>
      <stop offset="100%" stop-color="${LINE_COLOR}" stop-opacity="0"/>
    </linearGradient>
  </defs>

  <rect width="${W}" height="${H}" fill="#ffffff"/>
  <rect x="0" y="0" width="${W}" height="5" fill="#41608b"/>
  <rect x="0" y="5" width="5" height="${METRICS_Y - 5}" fill="#41608b" opacity="0.12"/>

  <text x="22" y="34" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="12" font-weight="700" letter-spacing="1"><tspan fill="#41608b">myStock</tspan><tspan fill="#fcaa1e">DNA</tspan></text>
  <text x="22" y="188" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="96" font-weight="700" fill="#fcaa1e">WINNING</text>
  <text x="22" y="280" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="64" font-weight="700" fill="#41608b">BY NOT LOSING</text>
  <text x="22" y="320" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="16" fill="#94a3b8">Risk managed. Backtested. Built to win.</text>

  ${gridYs.map(y => `<line x1="${CL}" y1="${y.toFixed(1)}" x2="${CR}" y2="${y.toFixed(1)}" stroke="#f1f5f9" stroke-width="1"/>`).join('\n  ')}
  <line x1="${CL}" y1="${CB}" x2="${CR}" y2="${CB}" stroke="#e2e8f0" stroke-width="1"/>

  ${benchPath ? `<path d="${benchPath}" fill="none" stroke="#cbd5e1" stroke-width="1.5" stroke-dasharray="6 4" stroke-linecap="round" clip-path="url(#chartClip)"/>` : ''}
  ${benchLastPt ? `<circle cx="${benchLastPt[0].toFixed(1)}" cy="${benchLastPt[1].toFixed(1)}" r="4" fill="#94a3b8" stroke="#ffffff" stroke-width="2"/>` : ''}
  ${benchLastPt ? `<text x="${(benchLastPt[0] + 8).toFixed(1)}" y="${(benchLastPt[1] + 4).toFixed(1)}" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="11" fill="#94a3b8">SPY</text>` : ''}

  <path d="${linePath}${areaClose}" fill="url(#areaGrad)" clip-path="url(#chartClip)"/>
  <path d="${linePath}" fill="none" stroke="${LINE_COLOR}" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" clip-path="url(#chartClip)"/>
  <circle cx="${lastPt[0].toFixed(1)}" cy="${lastPt[1].toFixed(1)}" r="5" fill="${LINE_COLOR}" stroke="#ffffff" stroke-width="2.5"/>

  ${startYear ? `<text x="${CL}" y="${CB + 18}" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="12" fill="#cbd5e1">${startYear}</text>` : ''}
  ${endYear ? `<text x="${CR}" y="${CB + 18}" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="12" fill="#cbd5e1" text-anchor="end">${endYear}</text>` : ''}

  <rect x="0" y="${METRICS_Y}" width="${W}" height="${H - METRICS_Y}" fill="#f8fafc"/>
  <line x1="0" y1="${METRICS_Y}" x2="${W}" y2="${METRICS_Y}" stroke="#e2e8f0" stroke-width="1"/>
  <line x1="${COL_W}" y1="${METRICS_Y + 20}" x2="${COL_W}" y2="${H - 20}" stroke="#e2e8f0" stroke-width="1"/>
  <line x1="${COL_W * 2}" y1="${METRICS_Y + 20}" x2="${COL_W * 2}" y2="${H - 20}" stroke="#e2e8f0" stroke-width="1"/>

  ${metricsSvg}
</svg>`
}

function buildFallbackSvg(): string {
  const W = 1200
  const H = 630
  const PL = 72
  return `<svg xmlns="http://www.w3.org/2000/svg" width="${W}" height="${H}" viewBox="0 0 ${W} ${H}">
  <rect width="${W}" height="${H}" fill="#ffffff"/>
  <rect x="0" y="0" width="${W}" height="5" fill="#41608b"/>
  <text x="${PL}" y="36" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="16" font-weight="700"><tspan fill="#41608b">myStock</tspan><tspan fill="#fcaa1e">DNA</tspan></text>
  <text x="${PL}" y="278" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="72" font-weight="700" fill="#fcaa1e">WINNING</text>
  <text x="${PL}" y="352" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="52" font-weight="700" fill="#41608b">BY NOT LOSING</text>
  <text x="${PL}" y="${H - 22}" font-family="Arial Narrow, Liberation Sans Narrow, sans-serif" font-size="12" fill="#cbd5e1">Hypothetical performance · Past performance is not indicative of future results</text>
</svg>`
}

// ─── In-memory caches (defineCachedEventHandler can't handle binary Buffer) ───

const _pngCache = new Map<string, { png: Buffer, ts: number }>()
const CACHE_TTL = 60 * 60 * 1000

let _spyCache: { points: PerformancePoint[], ts: number } | null = null
const SPY_CACHE_TTL = 24 * 60 * 60 * 1000

// ─── Handler ─────────────────────────────────────────────────────────────────

export default defineEventHandler(async (event) => {
  const id = event.context.params?.id
  if (!id) throw createError({ statusCode: 400, statusMessage: 'Missing id' })

  const query = getQuery(event)
  const type = String(query.type ?? 'portfolio')
  const cacheKey = `${id}:${type}`

  const hit = _pngCache.get(cacheKey)
  if (hit && Date.now() - hit.ts < CACHE_TTL) {
    setHeader(event, 'Content-Type', 'image/png')
    setHeader(event, 'Cache-Control', 'public, max-age=86400')
    return hit.png
  }

  const mteBaseUrl = process.env.NUXT_PUBLIC_MTE_BASE_URL ?? ''
  const mteToken = process.env.NUXT_PUBLIC_MTE_TOKEN ?? ''

  let svgStr = ''

  try {
    const entityUrl = `${mteBaseUrl}/performances?id=${encodeURIComponent(id)}&type=${encodeURIComponent(type)}&period=monthly`
    const spyUrl = `${mteBaseUrl}/tickers/SPY/performances?period=monthly`
    const now = Date.now()

    const spyFetch = (_spyCache && now - _spyCache.ts < SPY_CACHE_TTL)
      ? Promise.resolve<PerformancesResponse>({ data: _spyCache.points })
      : fetchMte<PerformancesResponse>(spyUrl, mteToken)

    const [entityRes, spyRes] = await Promise.allSettled([
      fetchMte<PerformancesResponse>(entityUrl, mteToken),
      spyFetch,
    ])

    const entityPoints = entityRes.status === 'fulfilled' ? (entityRes.value.data ?? []) : []
    const spyPoints = spyRes.status === 'fulfilled' ? (spyRes.value.data ?? []) : []
    if (spyRes.status === 'fulfilled' && (!_spyCache || now - _spyCache.ts >= SPY_CACHE_TTL)) {
      _spyCache = { points: spyPoints, ts: now }
    }

    const computed = computeMetrics(entityPoints)
    if (computed && computed.revenues.length > 1) {
      const entityStartDate = entityPoints[0]?.date ?? ''
      const alignedSpy = spyPoints.filter(p => p.date >= entityStartDate)
      const benchRevenues = alignedSpy.length > 1 ? computeRevenues(alignedSpy) : null

      svgStr = buildSvg(computed.revenues, entityPoints.map(p => p.date), computed.metrics, benchRevenues)
    }
    else {
      svgStr = buildFallbackSvg()
    }
  }
  catch (err) {
    console.error('[entity-og-image]', err)
    svgStr = buildFallbackSvg()
  }

  const fontDir = await getFontDir()
  const { Resvg } = await import('@resvg/resvg-js')
  const resvg = new Resvg(svgStr, {
    fitTo: { mode: 'width', value: 1200 },
    font: { loadSystemFonts: false, fontDirs: [fontDir] },
  })
  const png = resvg.render().asPng()

  _pngCache.set(cacheKey, { png, ts: Date.now() })

  setHeader(event, 'Content-Type', 'image/png')
  setHeader(event, 'Cache-Control', 'public, max-age=86400')
  return png
})
