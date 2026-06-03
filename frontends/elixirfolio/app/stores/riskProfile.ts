// The user's risk identity, captured in onboarding. The drawdown limit is the
// heart of it: the hard boundary Darwin manages the team to.
//
// Persistence note: the existing API user-settings endpoint only accepts a
// fixed set of boolean flags, so we cannot yet write the drawdown limit to the
// user profile server-side. Until a profile column exists, we persist locally
// (per browser) and inject the value into every optimization. This is a clearly
// scoped stub: swap `persist`/`hydrate` for a profile write when the column
// lands. The behavioral contract (the limit flows into every optimization) is
// already real, see useRiskMapping and useDarwinEngine.

const STORAGE_KEY = 'ef.riskProfile.v1'

interface PersistedProfile {
  drawdownLimit: number
  goal: string
  amount: number | null
  completed: boolean
}

export const useRiskProfileStore = defineStore('ef-risk-profile', () => {
  const drawdownLimit = ref(20) // percent, default 20
  const goal = ref('')
  const amount = ref<number | null>(null)
  const completed = ref(false)

  function hydrate() {
    if (typeof window === 'undefined') return
    try {
      const raw = window.localStorage.getItem(STORAGE_KEY)
      if (!raw) return
      const parsed = JSON.parse(raw) as PersistedProfile
      drawdownLimit.value = parsed.drawdownLimit ?? 20
      goal.value = parsed.goal ?? ''
      amount.value = parsed.amount ?? null
      completed.value = parsed.completed ?? false
    }
    catch {
      // Corrupt or unavailable storage. Fall back to defaults.
    }
  }

  function persist() {
    if (typeof window === 'undefined') return
    const payload: PersistedProfile = {
      drawdownLimit: drawdownLimit.value,
      goal: goal.value,
      amount: amount.value,
      completed: completed.value,
    }
    window.localStorage.setItem(STORAGE_KEY, JSON.stringify(payload))
  }

  // Keep storage in sync whenever any field changes.
  watch([drawdownLimit, goal, amount, completed], persist)

  function setDrawdownLimit(value: number) {
    drawdownLimit.value = Math.min(40, Math.max(5, Math.round(value)))
  }

  function completeOnboarding() {
    completed.value = true
  }

  // The engine parameters this profile maps to, used by every optimization.
  const riskParameters = computed(() => useRiskMapping().toParameters(drawdownLimit.value))

  return {
    drawdownLimit,
    goal,
    amount,
    completed,
    riskParameters,
    hydrate,
    persist,
    setDrawdownLimit,
    completeOnboarding,
  }
})
