import { escapeHtml, fetchJson } from './darwinOg'

interface EntityResponse {
  data?: {
    name?: string
    description?: unknown
  }
}

function stripHtml(html: string): string {
  return html.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim()
}

function extractDescription(description: unknown): string {
  if (!description) return ''
  // BlockEditor format: { blocks: [{ type, data: { text } }] }
  if (typeof description === 'object' && description !== null && 'blocks' in description) {
    const blocks = (description as { blocks: Array<{ data?: { text?: string } }> }).blocks
    return blocks
      .map(b => stripHtml(b.data?.text ?? ''))
      .filter(t => t.trim())
      .join(' ')
      .trim()
  }
  // Fallback: treat as plain string
  if (typeof description === 'string') return stripHtml(description)
  return ''
}

function truncate(str: string, max: number): string {
  if (str.length <= max) return str
  return str.slice(0, max - 1).trimEnd() + '…'
}

async function _generateEntityOgHtml(
  id: string,
  type: 'portfolio' | 'signal-account',
  baseUrl: string,
  publicHost: string,
  scheme: string,
): Promise<string> {
  const pageSlug = type === 'signal-account' ? 'strategies' : 'portfolios'
  const imageUrl = `${scheme}://${publicHost}/entity-og-image/${encodeURIComponent(id)}?type=${type}`
  const canonicalUrl = `${scheme}://${publicHost}/${pageSlug}/${encodeURIComponent(id)}`

  let title = 'myStockDNA Portfolio'
  let description = 'AI-managed portfolio strategy. Hypothetical performance. Past performance is not indicative of future results.'

  try {
    const result = await fetchJson<EntityResponse>(
      `${baseUrl}/api/entities/${encodeURIComponent(id)}?entity_type=${encodeURIComponent(type)}`,
      publicHost,
    )
    const entity = result.data
    if (entity?.name) title = entity.name
    const extracted = extractDescription(entity?.description)
    if (extracted) description = truncate(extracted, 200)
  }
  catch {
    // serve generic meta if entity fetch fails
  }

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

export const generateEntityOgHtml = defineCachedFunction(_generateEntityOgHtml, {
  maxAge: 60 * 60,
  getKey: (id, type) => `entity-og-html:${id}:${type}`,
})
