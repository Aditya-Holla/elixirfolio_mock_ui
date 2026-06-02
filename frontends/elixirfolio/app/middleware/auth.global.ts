// Best-effort auth bootstrap, reusing the base auth store and composable
// (Google OAuth, cookie session). We attempt to load the current user once.
// We deliberately do not hard-redirect when there is no session: the consumer
// app should still render its screens during local development when the API is
// not reachable. Real 401s on protected API calls are handled by the base $api
// plugin.
export default defineNuxtRouteMiddleware(async () => {
  const authStore = useAuthStore()
  const auth = useAuth()

  if (!authStore.user && !authStore.initialized) {
    try {
      await useCsrfCookie()
      await auth.setUser()
    }
    catch {
      // No session available (e.g. local dev without the API). Carry on.
    }
    authStore.initialized = true
  }

  return true
})
