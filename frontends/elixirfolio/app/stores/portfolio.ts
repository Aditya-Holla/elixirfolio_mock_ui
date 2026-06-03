// The live team after Darwin has sized it. "Coach my team" runs the real Darwin
// optimization against the included roster, bounded by the user's drawdown
// limit, then builds the Portfolio view model from the result.

export const usePortfolioStore = defineStore('ef-portfolio', () => {
  const roster = useRosterStore()
  const riskProfile = useRiskProfileStore()
  const engine = useDarwinEngine()
  const modelBuilder = usePortfolioModel()

  const coaching = ref(false)
  const coached = ref(false)
  const source = ref<AnalysisSource | null>(null)
  const model = ref<PortfolioModel | null>(null)

  // The handoff. Reuses the existing optimization endpoint, bounded by the
  // user's drawdown limit (carried in the engine request via the risk profile).
  async function coachMyTeam() {
    const included = roster.includedPlayers
    if (!included.length) return

    coaching.value = true
    try {
      const tickers = included.map(p => ({ ticker: p.ticker, name: p.fullName || p.ticker }))
      const result = await engine.runOptimization(tickers)
      source.value = result?.optimization_id ? 'engine' : 'mock'
      model.value = modelBuilder.build(included, result, {
        drawdownLimit: riskProfile.drawdownLimit,
        investAmount: riskProfile.amount ?? 10000,
      })
      coached.value = true
    }
    finally {
      coaching.value = false
    }
  }

  // Re-coach when the drawdown limit changes (Settings edit).
  async function recoach() {
    if (!coached.value) return
    await coachMyTeam()
  }

  function reset() {
    coached.value = false
    model.value = null
    source.value = null
  }

  return { coaching, coached, source, model, coachMyTeam, recoach, reset }
})
