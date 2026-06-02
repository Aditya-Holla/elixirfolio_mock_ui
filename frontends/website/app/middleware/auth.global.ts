export default defineNuxtRouteMiddleware(async () => {
  const authStore = useAuthStore()
  const auth = useAuth()

  if (!authStore.user && !authStore.initialized) {
    await useCsrfCookie()
    await auth.setUser()
    authStore.initialized = true
  }

  return true
})
