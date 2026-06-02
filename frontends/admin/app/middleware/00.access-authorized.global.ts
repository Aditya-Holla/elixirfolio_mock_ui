export default defineNuxtRouteMiddleware(async () => {
  const store = useAuthStore()
  const runtimeConfig = useRuntimeConfig()
  const authorizedRoles = ['admin', 'super-admin']
  const isAuthorized = authorizedRoles.some((role: string) => store.user?.roles?.includes(role))

  if (store.isLoggedIn && !isAuthorized) {
    return navigateTo(`https://${runtimeConfig.public.APP_SUBDOMAIN}`, {
      external: true,
      redirectCode: 302,
    })
  }
})
