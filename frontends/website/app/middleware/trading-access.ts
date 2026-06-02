export default defineNuxtRouteMiddleware((to) => {
  const { user } = useAuthStore()

  if (!user) {
    const redirectCookie = useCookie('auth.redirect')
    redirectCookie.value = to.fullPath
    return navigateTo('/trading/no-access')
  }

  if (!user.settings?.trading_access_enabled) {
    return navigateTo('/trading/no-access')
  }
})
