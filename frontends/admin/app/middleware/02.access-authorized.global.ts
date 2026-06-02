export default defineNuxtRouteMiddleware(async (to) => {
  const store = useAuthStore()
  const publicRoutes = ['/', '/login', '/signup']

  if (publicRoutes.includes(to.path) && store.isLoggedIn) {
    return navigateTo('/dashboard')
  }

  if (!store.isLoggedIn && !publicRoutes.includes(to.path)) {
    return navigateTo('/')
  }
})
