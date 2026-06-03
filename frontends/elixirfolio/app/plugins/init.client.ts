// Hydrate the locally-persisted stores on app start (client only, the app is
// SSR-disabled). The risk profile and subscription state live in localStorage
// for this build, see the notes in those stores.
export default defineNuxtPlugin(() => {
  useRiskProfileStore().hydrate()
  useSubscriptionStore().hydrate()
})
