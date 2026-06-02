import { computed, ref, watch, type Ref } from 'vue'

const DRAFT_ROW_H = 32
const DRAFT_HEADER_H = 36

type DraftPlayer = {
  ticker: string
  fullName: string
  cluster_label: string
  mvp_score: number
  is_foundation: boolean
}

export type DraftCluster = {
  label: string
  name: string
  dotClass: string
  tintClass: string
  players: DraftPlayer[]
}

const CLUSTER_PALETTE = [
  { dot: 'bg-blue-500', tint: 'bg-blue-500/10' },
  { dot: 'bg-violet-500', tint: 'bg-violet-500/10' },
  { dot: 'bg-emerald-500', tint: 'bg-emerald-500/10' },
  { dot: 'bg-amber-500', tint: 'bg-amber-500/10' },
  { dot: 'bg-rose-500', tint: 'bg-rose-500/10' },
  { dot: 'bg-cyan-500', tint: 'bg-cyan-500/10' },
  { dot: 'bg-fuchsia-500', tint: 'bg-fuchsia-500/10' },
  { dot: 'bg-lime-500', tint: 'bg-lime-500/10' },
  { dot: 'bg-orange-500', tint: 'bg-orange-500/10' },
  { dot: 'bg-slate-500', tint: 'bg-slate-500/10' },
] as const

export function useDraftBoardView(
  playersRef: Ref<Array<Record<string, unknown>>>,
  excludedPlayersRef: Ref<string[]>,
  callbacks: {
    onExcludePlayers?: (tickers: string[]) => void
    onIncludePlayers?: (tickers: string[]) => void
  },
) {
  const hasInteraction = computed(() =>
    Boolean(callbacks.onExcludePlayers && callbacks.onIncludePlayers),
  )

  const excludedSet = computed(() =>
    new Set((excludedPlayersRef.value || []).map(String)),
  )

  const clusters = computed<DraftCluster[]>(() => {
    const bucket = new Map<string, DraftPlayer[]>()
    ;(playersRef.value || []).forEach((row) => {
      const ticker = String(row.ticker || '')
      if (!ticker) return
      const fullName = String(row.player || row.ticker || ticker)
      const label = String(row.cluster_label || row.cluster || 'unknown')
      bucket.set(label, bucket.get(label) ?? [])
      bucket.get(label)!.push({
        ticker,
        fullName,
        cluster_label: label,
        mvp_score: Number(row.mvp_score || 0),
        is_foundation: Boolean(row.is_foundation),
      })
    })

    return [...bucket.entries()]
      .map(([label, players], idx) => {
        const palette = CLUSTER_PALETTE[idx % CLUSTER_PALETTE.length]!
        const nameParts = label.split(' ')
        const name = !label
          ? 'Unknown'
          : label.toLowerCase().startsWith('cluster')
            ? label
            : 'Cluster ' + (nameParts.at(-1) ?? label)
        return {
          label,
          name,
          dotClass: palette.dot,
          tintClass: palette.tint,
          players: [...players].sort((a, b) => b.mvp_score - a.mvp_score),
        }
      })
      .sort((a, b) => a.name.localeCompare(b.name))
  })

  const maxClusterSize = computed(() =>
    Math.max(1, ...clusters.value.map(c => c.players.length)),
  )

  const sliderTrackHeight = computed(() =>
    Math.max(1, maxClusterSize.value - 1) * DRAFT_ROW_H,
  )

  const computeInitialTopN = () => {
    if (!clusters.value.length) return 1
    if (excludedSet.value.size === 0) return maxClusterSize.value
    const perClusterN = clusters.value.map((cluster) => {
      let deepest = 1
      cluster.players.forEach((p, idx) => {
        if (!excludedSet.value.has(p.ticker)) deepest = Math.max(deepest, idx + 1)
      })
      return deepest
    })
    return Math.min(maxClusterSize.value, Math.max(1, ...perClusterN))
  }

  const topN = ref(1)
  const initSigRef = ref('')

  watch([clusters, maxClusterSize], () => {
    const sig = [clusters.value.length, maxClusterSize.value, playersRef.value.length].join(':')
    if (sig !== initSigRef.value) {
      topN.value = computeInitialTopN()
      initSigRef.value = sig
    }
  }, { immediate: true })

  const applyTopN = (n: number) => {
    if (!hasInteraction.value || !callbacks.onExcludePlayers || !callbacks.onIncludePlayers) return
    const clusterTickers = new Set(clusters.value.flatMap(c => c.players.map(p => p.ticker)))
    const desired = new Set<string>()
    clusters.value.forEach(cluster =>
      cluster.players.forEach((p, idx) => {
        if (idx + 1 > n) desired.add(p.ticker)
      }),
    )
    const toExclude = [...desired].filter(t => !excludedSet.value.has(t))
    const toInclude = [...excludedSet.value].filter(t => clusterTickers.has(t) && !desired.has(t))
    if (toExclude.length) callbacks.onExcludePlayers(toExclude)
    if (toInclude.length) callbacks.onIncludePlayers(toInclude)
  }

  const sliderModelValue = computed({
    get: () => topN.value,
    set: (val: number | number[]) => {
      const v = Array.isArray(val) ? val[0]! : val
      topN.value = Math.max(1, Math.min(maxClusterSize.value, v))
      applyTopN(topN.value)
    },
  })

  const sliderExcluded = computed(() => {
    const set = new Set<string>()
    clusters.value.forEach(cluster =>
      cluster.players.forEach((p, idx) => {
        if (idx + 1 > topN.value) set.add(p.ticker)
      }),
    )
    return set
  })

  const overrideTickers = computed(() => {
    const result: string[] = []
    clusters.value.forEach(cluster =>
      cluster.players.forEach((p) => {
        if (sliderExcluded.value.has(p.ticker) !== excludedSet.value.has(p.ticker))
          result.push(p.ticker)
      }),
    )
    return result
  })

  const togglePlayer = (ticker: string) => {
    if (!hasInteraction.value || !callbacks.onExcludePlayers || !callbacks.onIncludePlayers) return
    if (excludedSet.value.has(ticker)) callbacks.onIncludePlayers([ticker])
    else callbacks.onExcludePlayers([ticker])
  }

  const includedCount = computed(() =>
    playersRef.value.length - excludedSet.value.size,
  )

  const avgMvp = computed(() => {
    const inc = (playersRef.value || []).filter(p =>
      !excludedSet.value.has(String(p.ticker || '')),
    )
    if (!inc.length) return 0
    return inc.reduce((s, p) => s + Number(p.mvp_score || 0), 0) / inc.length
  })

  const railHeight = computed(() => DRAFT_HEADER_H + DRAFT_ROW_H + sliderTrackHeight.value)

  return {
    ROW_H: DRAFT_ROW_H,
    HEADER_H: DRAFT_HEADER_H,
    hasInteraction,
    excludedSet,
    clusters,
    maxClusterSize,
    sliderTrackHeight,
    topN,
    sliderModelValue,
    sliderExcluded,
    overrideTickers,
    includedCount,
    avgMvp,
    railHeight,
    applyTopN,
    togglePlayer,
  }
}
