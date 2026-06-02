export const useAuthStore = defineStore('auth', () => {
  const user: Ref<UserProfile> | Ref<undefined> = ref()
  const initialized = ref(false)

  const isLoggedIn: Ref<boolean> = computed(() => !!user.value)

  const setUser = (profile: UserProfile) => {
    user.value = profile
  }

  const reset = () => user.value = undefined

  return { user, initialized, isLoggedIn, setUser, reset }
})
