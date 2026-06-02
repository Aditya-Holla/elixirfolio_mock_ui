export default defineEventHandler((event) => {
  const { APP_DOMAIN } = useRuntimeConfig()
  const origin = getHeader(event, 'origin')

  // Allow APP_DOMAIN and all its subdomains
  const escapedDomain = APP_DOMAIN.replace(/\./g, '\\.')
  const pattern = new RegExp(`^https?://([\\w-]+\\.)*${escapedDomain}$`)
  const isAllowed = origin && pattern.test(origin)

  if (isAllowed) {
    setHeader(event, 'Access-Control-Allow-Origin', origin)
    setHeader(event, 'Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
    setHeader(event, 'Access-Control-Allow-Headers', '*')
  }

  if (event.method === 'OPTIONS') {
    setHeader(event, 'Access-Control-Max-Age', 86400)
    return null
  }
})
