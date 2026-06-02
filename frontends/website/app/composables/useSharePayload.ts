const DISCLOSURE = 'Hypothetical performance. Past performance is not indicative of future results.'

export interface ShareMetrics {
  cagr?: number | null
  sharpeRatio?: number | null
  maxDrawdown?: number | null
}

export interface LabeledShareMetrics {
  label: string
  metrics: ShareMetrics
}

const formatMetricsLine = (m: ShareMetrics): string => {
  const parts: string[] = []
  if (m.cagr != null) parts.push(`CAGR ${(Number(m.cagr) * 100).toFixed(1)}%`)
  if (m.sharpeRatio != null) parts.push(`Sharpe ${Number(m.sharpeRatio).toFixed(2)}`)
  if (m.maxDrawdown != null) parts.push(`Max DD ${(Number(m.maxDrawdown) * 100).toFixed(1)}%`)
  return parts.join(' · ')
}

export const buildShareText = (
  title: string,
  metrics?: ShareMetrics | LabeledShareMetrics[] | null,
  disclosure = DISCLOSURE,
): string => {
  const parts: string[] = [title]

  if (Array.isArray(metrics)) {
    for (const { label, metrics: m } of metrics) {
      const line = formatMetricsLine(m)
      if (line) parts.push(`${label}: ${line}`)
    }
  }
  else if (metrics) {
    const line = formatMetricsLine(metrics)
    if (line) parts.push(line)
  }

  parts.push(disclosure)
  return parts.join('\n')
}

export const captureElementToPngFile = async (
  elementId: string,
  fileName = 'sparkline.png',
): Promise<File | null> => {
  try {
    const el = document.getElementById(elementId)
    if (!el) return null

    const plotlyEl = el.querySelector('.js-plotly-plot') as HTMLElement | null
    if (plotlyEl) {
      const { default: Plotly } = await import('plotly.js-dist-min')
      const dataUrl = await (Plotly as unknown as { toImage: (el: HTMLElement, opts: object) => Promise<string> }).toImage(plotlyEl, { format: 'png', width: 1200, height: 630 })
      const res = await fetch(dataUrl)
      const blob = await res.blob()
      return new File([blob], fileName, { type: 'image/png' })
    }

    const canvas = el.querySelector('canvas') as HTMLCanvasElement | null
    if (!canvas) return null
    return new Promise(resolve =>
      canvas.toBlob(blob => resolve(blob ? new File([blob], fileName, { type: 'image/png' }) : null), 'image/png'),
    )
  }
  catch {
    return null
  }
}

// Twitter counts every URL as 23 chars regardless of actual length (t.co wrapping)
export const TWITTER_URL_CHARS = 23
export const TWITTER_MAX_CHARS = 280

// For Twitter: all lines except disclosure (last line) — disclosure is too long
export const buildXDraftText = (summaryText: string): string => {
  const lines = summaryText.split('\n')
  return lines.slice(0, -1).join('\n')
}

// For LinkedIn: full text + URL appended — user copies this and pastes into LinkedIn
export const buildLinkedInDraftText = (summaryText: string, canonicalUrl: string): string => {
  return `${summaryText}\n\n${canonicalUrl}`
}

// Twitter Web Intent — text and url are separate params; Twitter appends url after text
export const buildXIntentUrl = (text: string, url: string): string => {
  const params = new URLSearchParams({ text, url })
  return `https://x.com/intent/post?${params}`
}

// LinkedIn only supports the url param — pre-filled post text is not possible
export const buildLinkedInIntentUrl = (url: string): string => {
  const params = new URLSearchParams({ url })
  return `https://www.linkedin.com/sharing/share-offsite/?${params}`
}
