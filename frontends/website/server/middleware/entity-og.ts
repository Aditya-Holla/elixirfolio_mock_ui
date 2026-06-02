import { isBot } from '../utils/darwinOg'
import { generateEntityOgHtml } from '../utils/entityOg'

const PORTFOLIO_RE = /^\/portfolios\/([^/?#]+)(?:\/|$)/
const STRATEGY_RE = /^\/strategies\/([^/?#]+)(?:\/|$)/

export default defineEventHandler(async (event) => {
  const url = getRequestURL(event)

  const portfolioMatch = PORTFOLIO_RE.exec(url.pathname)
  const strategyMatch = STRATEGY_RE.exec(url.pathname)
  if (!portfolioMatch && !strategyMatch) return

  const ua = getRequestHeader(event, 'user-agent') || ''
  if (!isBot(ua)) return

  const id = portfolioMatch ? portfolioMatch[1] : strategyMatch![1]
  const type = strategyMatch ? 'signal-account' : 'portfolio'

  const publicHost = process.env.NUXT_PUBLIC_APP_DOMAIN ?? ''
  const baseUrl = process.env.APP_ENV === 'production' ? `https://${publicHost}` : 'https://nginx'

  setHeader(event, 'Content-Type', 'text/html; charset=utf-8')
  setHeader(event, 'Cache-Control', 'public, max-age=3600')

  return generateEntityOgHtml(id, type, baseUrl, publicHost, 'https')
})
