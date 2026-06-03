// The roster, in two tiers, matching the build flow:
//   pool  — every candidate you have drafted from any source (the Draft screen)
//   team  — the subset you have actually chosen to field (the Build screen)
// A drafted candidate starts in the pool only. You add it to the team on the
// Build screen. Player stats are available wherever a player is selected.

export const useRosterStore = defineStore('ef-roster', () => {
  const engine = useDarwinEngine()
  const universe = useTickerUniverse()

  // The drafted candidates (the pool).
  const tickers = ref<RosterTicker[]>([])
  // Latest analytics bundle (players + quadrant points) for the whole pool.
  const bundle = ref<AnalyticsBundle | null>(null)
  // Tickers the user has put on the team (subset of the pool).
  const team = ref<string[]>([])
  // The selected player whose stats card is open.
  const selected = ref<string | null>(null)

  const source = ref<AnalysisSource | null>(null)
  const analyzing = ref(false)
  const pending = ref<string[]>([])
  const lastResult = ref<OptimizationResult | null>(null)

  const hasPlayers = computed(() => tickers.value.length > 0)
  const hasTeam = computed(() => team.value.length > 0)

  // Every drafted candidate, with its on-team state.
  const players = computed<Player[]>(() => {
    const onTeam = new Set(team.value)
    const list = bundle.value?.players ?? []
    return list.map(p => ({ ...p, onTeam: onTeam.has(p.ticker) }))
  })

  // The players actually on the team. Used by backtest, balance, lock-in, portfolio.
  const includedPlayers = computed(() => players.value.filter(p => p.onTeam))

  const selectedPlayer = computed<Player | null>(() => {
    if (!selected.value) return null
    return players.value.find(p => p.ticker === selected.value) ?? null
  })

  const isPending = (ticker: string) => pending.value.includes(ticker)
  const isOnTeam = (ticker: string) => team.value.includes(ticker)
  const inPool = (ticker: string) => tickers.value.some(t => t.ticker === ticker.toUpperCase())

  // Re-run analysis for the whole pool.
  async function runAnalysis(newTickers: string[] = []) {
    if (!tickers.value.length) {
      bundle.value = null
      source.value = null
      return
    }
    analyzing.value = true
    pending.value = [...new Set([...pending.value, ...newTickers])]
    try {
      const outcome = await engine.analyzeRoster(tickers.value)
      bundle.value = outcome.bundle
      source.value = outcome.source
      lastResult.value = outcome.result
    }
    finally {
      pending.value = []
      analyzing.value = false
    }
  }

  // Drafting adds a candidate to the pool (not the team).
  function addTicker(ticker: string, name?: string) {
    const symbol = ticker.toUpperCase()
    if (tickers.value.some(t => t.ticker === symbol)) {
      selected.value = symbol
      return
    }
    tickers.value.push({ ticker: symbol, name: name ?? universe.nameFor(symbol) })
    selected.value = symbol
    runAnalysis([symbol])
  }

  function addMany(entries: RosterTicker[]) {
    const added: string[] = []
    for (const entry of entries) {
      const symbol = entry.ticker.toUpperCase()
      if (tickers.value.some(t => t.ticker === symbol)) continue
      tickers.value.push({ ticker: symbol, name: entry.name || universe.nameFor(symbol) })
      added.push(symbol)
    }
    if (added.length) runAnalysis(added)
  }

  // Removes a candidate from the pool entirely (and the team).
  function removeTicker(ticker: string) {
    tickers.value = tickers.value.filter(t => t.ticker !== ticker)
    team.value = team.value.filter(t => t !== ticker)
    if (selected.value === ticker) selected.value = null
    runAnalysis()
  }

  // Team selection (the Build screen).
  function toggleTeam(ticker: string) {
    if (!inPool(ticker)) return
    if (team.value.includes(ticker)) team.value = team.value.filter(t => t !== ticker)
    else team.value = [...team.value, ticker]
  }

  function addToTeam(ticker: string) {
    if (inPool(ticker) && !team.value.includes(ticker)) team.value = [...team.value, ticker]
  }

  // Draft a candidate and put it straight on the team (used by the Inspo page,
  // where you add directly).
  function draftToTeam(ticker: string, name?: string) {
    const symbol = ticker.toUpperCase()
    addTicker(symbol, name)
    if (!team.value.includes(symbol)) team.value = [...team.value, symbol]
  }

  function addAllToTeam() {
    team.value = tickers.value.map(t => t.ticker)
  }

  function clearTeam() {
    team.value = []
  }

  function select(ticker: string | null) {
    selected.value = ticker
  }

  function reset() {
    tickers.value = []
    bundle.value = null
    team.value = []
    selected.value = null
    source.value = null
    lastResult.value = null
  }

  return {
    tickers,
    bundle,
    team,
    selected,
    source,
    analyzing,
    pending,
    lastResult,
    hasPlayers,
    hasTeam,
    players,
    includedPlayers,
    selectedPlayer,
    isPending,
    isOnTeam,
    inPool,
    runAnalysis,
    addTicker,
    addMany,
    removeTicker,
    toggleTeam,
    addToTeam,
    draftToTeam,
    addAllToTeam,
    clearTeam,
    select,
    reset,
  }
})
