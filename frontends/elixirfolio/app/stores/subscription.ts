// Subscription state. ElixirFolio is a flat 14.99 per month: no AUM fees, no
// tiers, no upsells, the same product whether the portfolio is 1,000 or
// 1,000,000. Payment itself is stubbed for this build (no real Stripe call): the
// mock subscribe simply flips an active flag, persisted locally. Swap `subscribe`
// for a real checkout session when payments land.

const STORAGE_KEY = 'ef.subscription.v1'

export const PRICE_PER_MONTH = 14.99

export const useSubscriptionStore = defineStore('ef-subscription', () => {
  const active = ref(false)
  const since = ref<string | null>(null)

  function hydrate() {
    if (typeof window === 'undefined') return
    try {
      const raw = window.localStorage.getItem(STORAGE_KEY)
      if (!raw) return
      const parsed = JSON.parse(raw) as { active: boolean, since: string | null }
      active.value = parsed.active
      since.value = parsed.since
    }
    catch {
      // ignore
    }
  }

  function persist() {
    if (typeof window === 'undefined') return
    window.localStorage.setItem(STORAGE_KEY, JSON.stringify({ active: active.value, since: since.value }))
  }

  watch([active, since], persist)

  // Stubbed checkout. A real build replaces this with a Stripe Checkout session.
  function subscribe() {
    active.value = true
    since.value = new Date().toISOString().slice(0, 10)
  }

  function cancel() {
    active.value = false
    since.value = null
  }

  return { active, since, hydrate, subscribe, cancel }
})
