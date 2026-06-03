// The roster: the team the manager is drafting. Source of truth for which
// players are on the board, which are benched (excluded, not deleted), which is
// selected, and the latest analytics bundle from the engine. Shared by the Build
// screen, the handoff, and Portfolio.

export const useRosterStore = defineStore('ef-roster', () => {
  const engine = useDarwinEngine()
  const universe = useTickerUniverse()

  // The drafted tickers (the draft list).
  const tickers = ref<RosterTicker[]>([])
  // Latest analytics bundle (players + quadrant points).
  const bundle = ref<AnalyticsBundle | null>(null)
  // Benched tickers. Benched, not deleted.
  const excluded = ref<string[]>([])
  // The selected player whose analysis card is open.
  const selected = ref<string | null>(null)

  // Where the current analytics came from: the live engine or the mock fallback.
  const source = ref<AnalysisSource | null>(null)
  // Whole-board analysis in flight.
  const analyzing = ref(false)
  // Newly added tickers awaiting their first scores (Darwin is analyzing).
  const pending = ref<string[]>([])
  // The most recent optimization result, handed to Portfolio.
  const lastResult = ref<OptimizationResult | null>(null)

  const hasPlayers = computed(() => tickers.value.length > 0)

  // Players merged with client-side exclusion state, keyed for the court/roster.
  const players = computed<Player[]>(() => {
    const excludedSet = new Set(excluded.value)
    const list = bundle.value?.players ?? []
    return list.map(p => ({ ...p, isExcluded: excludedSet.has(p.ticker) }))
  })

  const includedPlayers = computed(() => players.value.filter(p => !p.isExcluded))

  const selectedPlayer = computed<Player | null>(() => {
    if (!selected.value) return null
    return players.value.find(p => p.ticker === selected.value) ?? null
  })

  const isPending = (ticker: string) => pending.value.includes(ticker)
  const isExcluded = (ticker: string) => excluded.value.includes(ticker)

  // Re-run analysis for the whole roster. Newly added tickers are shown as
  // pending until scores return.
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

  // Adds many tickers at once (e.g. copying a Hall of Fame lineup) with a single
  // analysis run.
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

  // Removes a player from the draft entirely (different from benching).
  function removeTicker(ticker: string) {
    tickers.value = tickers.value.filter(t => t.ticker !== ticker)
    excluded.value = excluded.value.filter(t => t !== ticker)
    if (selected.value === ticker) selected.value = null
    runAnalysis()
  }

  // Benches or un-benches a player. Benched players stay on the roster.
  function toggleExcluded(ticker: string) {
    if (excluded.value.includes(ticker)) {
      excluded.value = excluded.value.filter(t => t !== ticker)
    }
    else {
      excluded.value = [...excluded.value, ticker]
    }
  }

  function select(ticker: string | null) {
    selected.value = ticker
  }

  function reset() {
    tickers.value = []
    bundle.value = null
    excluded.value = []
    selected.value = null
    source.value = null
    lastResult.value = null
  }

  return {
    tickers,
    bundle,
    excluded,
    selected,
    source,
    analyzing,
    pending,
    lastResult,
    hasPlayers,
    players,
    includedPlayers,
    selectedPlayer,
    isPending,
    isExcluded,
    runAnalysis,
    addTicker,
    addMany,
    removeTicker,
    toggleExcluded,
    select,
    reset,
  }
})
