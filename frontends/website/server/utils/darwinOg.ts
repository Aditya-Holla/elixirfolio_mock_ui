import https from 'node:https'
import http from 'node:http'
import type { Darwin5State } from '../../app/interfaces/darwin'

const BOT_RE = /twitterbot|facebookexternalhit|linkedinbot|whatsapp|slackbot|telegrambot|discordbot|applebot|googlebot|bingbot|pinterestbot/i

const PORTFOLIO_PRIORITY = ['moderate', 'aggressive', 'conservative', 'growth', 'very-aggressive']

export function isBot(ua: string): boolean {
  return BOT_RE.test(ua)
}

export function escapeHtml(str: string): string {
  return str
    .replace(/&/g, '&amp;')
    .replace(/"/g, '&quot;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
}

interface OptimizationResponse {
  darwin_state?: Darwin5State
}

interface PlayerAnalysisResponse {
  data?: {
    plot_data?: string
    portfolio_metrics?: string
  }
}

export function fetchJson<T>(url: string, publicHost: string, body?: object): Promise<T> {
  return new Promise((resolve, reject) => {
    const parsedUrl = new URL(url)
    const bodyStr = body ? JSON.stringify(body) : undefined
    const options = {
      hostname: parsedUrl.hostname,
      path: parsedUrl.pathname + parsedUrl.search,
      method: body ? 'POST' : 'GET',
      headers: {
        Accept: 'application/json',
        Host: publicHost,
        ...(bodyStr && {
          'Content-Type': 'application/json',
          'Content-Length': Buffer.byteLength(bodyStr),
        }),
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
        catch { reject(new Error('Invalid JSON')) }
      })
    })
    req.on('error', reject)
    if (bodyStr) req.write(bodyStr)
    req.end()
  })
}

export async function generateDarwinOgHtml(
  optimizationId: string,
  engine: string,
  baseUrl: string,
  publicHost: string,
  scheme: string,
): Promise<string> {
  const imageUrl = `${scheme}://${publicHost}/darwin-og-image/${encodeURIComponent(optimizationId)}?engine=${engine}`
  let canonicalUrl = `${scheme}://${publicHost}/darwin-latest?optimization_id=${encodeURIComponent(optimizationId)}&engine=${engine}`

  let metricsLine = ''
  try {
    const optResult = await fetchJson<OptimizationResponse>(
      `${baseUrl}/api/optimize/darwin-v5?optimization_id=${encodeURIComponent(optimizationId)}`,
      publicHost,
    )

    const darwinState = optResult.darwin_state
    canonicalUrl = `${scheme}://${publicHost}/darwin-latest?${buildDarwin5ShareQuery(darwinState ?? {}, [], optimizationId, engine)}`

    const riskLevels = darwinState?.configuration?.risk_levels ?? PORTFOLIO_PRIORITY

    const result = await fetchJson<PlayerAnalysisResponse>(
      `${baseUrl}/api/optimize/darwin-v5/player-analysis`,
      publicHost,
      {
        optimization_id: optimizationId,
        chart_type: 'timeline',
        analysis_type: 'performance',
        risk_levels: riskLevels,
        period: null,
        indicators: [],
      },
    )

    const metrics = JSON.parse(result.data?.portfolio_metrics ?? 'null') || {}
    const key = PORTFOLIO_PRIORITY.find(k => k in metrics) ?? Object.keys(metrics)[0]
    const m = key ? (metrics as Record<string, Record<string, number>>)[key] : null

    if (m) {
      metricsLine = [
        m.cagr != null && `CAGR ${(m.cagr * 100).toFixed(1)}%`,
        m.sharpe_ratio != null && `Sharpe ${m.sharpe_ratio.toFixed(2)}`,
        m.max_draw_down != null && `Max DD ${(m.max_draw_down * 100).toFixed(1)}%`,
      ].filter(Boolean).join(' · ')
    }
  }
  catch {
    // serve meta without metrics if API fails
  }

  const title = 'myStockDNA Darwin Portfolio'
  const description = `Checkout this strategy that I created using the Darwin Optimizer. Hypothetical performance. Past performance is not indicative of future results.`

  const titleEsc = escapeHtml(title)
  const descEsc = escapeHtml(description)

  return `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>${titleEsc} | myStockDNA</title>
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="myStockDNA">
  <meta property="og:title" content="${titleEsc}">
  <meta property="og:description" content="${descEsc}">
  <meta property="og:image" content="${imageUrl}">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:url" content="${canonicalUrl}">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="${titleEsc}">
  <meta name="twitter:description" content="${descEsc}">
  <meta name="twitter:image" content="${imageUrl}">
</head>
<body></body>
</html>`
}
