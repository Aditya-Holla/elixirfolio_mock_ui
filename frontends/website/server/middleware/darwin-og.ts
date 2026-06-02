export default defineEventHandler(async (event) => {
  const url = getRequestURL(event)
  if (url.pathname !== '/darwin-latest') return

  const ua = getRequestHeader(event, 'user-agent') || ''
  if (!isBot(ua)) return

  const optimizationId = url.searchParams.get('optimization_id')
  if (!optimizationId) return

  const engine = url.searchParams.get('engine') || '5'
  const publicHost = process.env.NUXT_PUBLIC_APP_DOMAIN ?? ''
  const baseUrl = process.env.APP_ENV === 'production' ? `https://${publicHost}` : 'https://nginx'

  setHeader(event, 'Content-Type', 'text/html; charset=utf-8')
  setHeader(event, 'Cache-Control', 'public, max-age=3600')

  return generateDarwinOgHtml(optimizationId, engine, baseUrl, publicHost, 'https')
})
