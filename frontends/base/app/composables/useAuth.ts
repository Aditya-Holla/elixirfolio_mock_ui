import { useCookie } from '#app'

export default function useAuth() {
  const authStore = useAuthStore()
  const { isLoggedIn, user } = storeToRefs(useAuthStore())

  const userCookie = useCookie('auth.user')

  const resetSession = () => {
    authStore.reset()
    window.location.reload()
  }

  return {
    async setUser() {
      const { data } = await useGet('/me')

      if (data) {
        const user = data?.data

        authStore.setUser(user)
        userCookie.value = user
      }
    },
    async logout() {
      const { error } = await useDelete('/auth/logout', {}, { baseURL: '' })

      if (error) {
        return
      }

      resetSession()
    },
    resetSession,
    isLoggedIn,
    user,
  }
}
