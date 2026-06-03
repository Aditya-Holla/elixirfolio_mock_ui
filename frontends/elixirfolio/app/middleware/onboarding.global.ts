// Gate the app behind first-run onboarding. Until the user has set their risk
// identity (the drawdown limit), send them to the onboarding flow. Runs after
// auth.global (alphabetical order) and after the init.client plugin has hydrated
// the store.
export default defineNuxtRouteMiddleware((to) => {
  // Onboarding itself is always reachable.
  if (to.path === '/onboarding') return

  const riskProfile = useRiskProfileStore()
  if (!riskProfile.completed) {
    return navigateTo('/onboarding')
  }
})
