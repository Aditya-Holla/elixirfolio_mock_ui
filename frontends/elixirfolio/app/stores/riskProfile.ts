// The user's risk identity, captured in onboarding. It is a named risk profile
// the user chooses, from Conservative to Aggressive Growth. The profile is the
// single behavioral input: it sets the risk band and volatility target Darwin
// runs every optimization at, and it implies the drop budget the team is held to.
//
// Persistence note: the existing API user-settings endpoint only accepts a fixed
// set of boolean flags, so we cannot yet write the profile to the user record
// server-side. Until a column exists, we persist locally (per browser) and inject
// the value into every optimization. The behavioral contract (the profile flows
// into every optimization) is already real, see riskParameters and useDarwinEngine.

const STORAGE_KEY = 'ef.riskProfile.v2'

export interface RiskProfileTier {
  key: string
  label: string
  tagline: string
  band: string // engine risk_level_for_optimization / risk_levels value
  volTarget: number // engine target_portfolio_volatility (decimal)
  typicalDrop: number // the drop, in percent, to expect and be held to
  detail: string
}

// The ladder of profiles. Bands map to the engine's v5 risk levels.
export const RISK_PROFILES: RiskProfileTier[] = [
  {
    key: 'conservative',
    label: 'Conservative',
    tagline: 'Protect first, grow slowly',
    band: 'conservative',
    volTarget: 0.06,
    typicalDrop: 12,
    detail: 'Darwin keeps a firm hand on risk. Expect smaller swings, around a 12% drop at the worst, and steadier, slower growth. Best if a big fall would keep you up at night.',
  },
  {
    key: 'balanced',
    label: 'Balanced',
    tagline: 'Grow, but sleep at night',
    band: 'moderate',
    volTarget: 0.10,
    typicalDrop: 18,
    detail: 'A mix of growth and defense. Expect moderate swings, around an 18% drop at the worst. The middle path most people start with.',
  },
  {
    key: 'growth',
    label: 'Growth',
    tagline: 'Lean into the upside',
    band: 'growth',
    volTarget: 0.14,
    typicalDrop: 26,
    detail: 'More offense, more room to run. Expect larger swings, around a 26% drop at the worst. Best if you have time and can ride out the rough patches.',
  },
  {
    key: 'aggressive',
    label: 'Aggressive Growth',
    tagline: 'Maximum offense',
    band: 'aggressive',
    volTarget: 0.19,
    typicalDrop: 35,
    detail: 'Darwin lets the team run hot. Expect big swings, around a 35% drop at the worst. Only if you can truly stomach watching it fall and stay invested anyway.',
  },
]

const DEFAULT_LEVEL = 'balanced'

// The rebalance cadences offered in the build tab. Value is the engine's
// single-character rebalancing_frequency code.
export const REBALANCE_OPTIONS = [
  { value: 'M', label: 'Monthly', note: 'Darwin tunes weights every month.' },
  { value: 'Q', label: 'Quarterly', note: 'A lighter touch, four times a year.' },
  { value: 'A', label: 'Annually', note: 'Set it and review once a year.' },
]

interface PersistedProfile {
  riskLevel: string
  goal: string
  amount: number | null
  completed: boolean
  rebalanceFrequency: string
}

export const useRiskProfileStore = defineStore('ef-risk-profile', () => {
  const riskLevel = ref<string>(DEFAULT_LEVEL)
  const goal = ref('')
  const amount = ref<number | null>(null)
  const completed = ref(false)
  const rebalanceFrequency = ref('M') // how often Darwin rebalances

  const profile = computed<RiskProfileTier>(
    () => RISK_PROFILES.find(p => p.key === riskLevel.value) ?? RISK_PROFILES[1]!,
  )

  // The drop budget implied by the chosen profile, in percent. Downstream code
  // (drawdown budget, backtest, sizing) reads this as the limit Darwin holds to.
  const drawdownLimit = computed(() => profile.value.typicalDrop)

  function hydrate() {
    if (typeof window === 'undefined') return
    try {
      const raw = window.localStorage.getItem(STORAGE_KEY)
      if (!raw) return
      const parsed = JSON.parse(raw) as PersistedProfile
      riskLevel.value = parsed.riskLevel ?? DEFAULT_LEVEL
      goal.value = parsed.goal ?? ''
      amount.value = parsed.amount ?? null
      completed.value = parsed.completed ?? false
      rebalanceFrequency.value = parsed.rebalanceFrequency ?? 'M'
    }
    catch {
      // Corrupt or unavailable storage. Fall back to defaults.
    }
  }

  function persist() {
    if (typeof window === 'undefined') return
    const payload: PersistedProfile = {
      riskLevel: riskLevel.value,
      goal: goal.value,
      amount: amount.value,
      completed: completed.value,
      rebalanceFrequency: rebalanceFrequency.value,
    }
    window.localStorage.setItem(STORAGE_KEY, JSON.stringify(payload))
  }

  watch([riskLevel, goal, amount, completed, rebalanceFrequency], persist)

  function setRiskLevel(key: string) {
    if (RISK_PROFILES.some(p => p.key === key)) riskLevel.value = key
  }

  function completeOnboarding() {
    completed.value = true
  }

  // The engine parameters this profile maps to, used by every optimization.
  const riskParameters = computed(() => ({
    risk_levels: [profile.value.band],
    risk_level_for_optimization: profile.value.band,
    target_portfolio_volatility: profile.value.volTarget,
  }))

  return {
    riskLevel,
    profile,
    drawdownLimit,
    goal,
    amount,
    completed,
    rebalanceFrequency,
    riskParameters,
    hydrate,
    persist,
    setRiskLevel,
    completeOnboarding,
  }
})
