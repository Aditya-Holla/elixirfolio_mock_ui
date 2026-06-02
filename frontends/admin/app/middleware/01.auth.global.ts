export default defineNuxtRouteMiddleware(async () => {
  const { $api } = useNuxtApp()
  const store = useAuthStore()

  if (store.isLoggedIn) {
    return
  }

  const { data } = await useAsyncData(() => $api('/me'))

  if (data.value) {
    store.setUser(data.value?.data)
  }
})
