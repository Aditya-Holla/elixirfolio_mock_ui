<script setup lang="ts">
// The draft board: your drafted players in cluster columns, ranked by MVP. The
// Top-N slider cuts the include/exclude line, keeping the top N of every cluster
// on the team and benching the rest. Click any player to override. A fast way to
// shape the team and keep it balanced across clusters.
const roster = useRosterStore()

const clusters = computed(() => {
  const groups = new Map<string, Player[]>()
  for (const p of roster.players) {
    const key = p.cluster_label
    if (!groups.has(key)) groups.set(key, [])
    groups.get(key)!.push(p)
  }
  return [...groups.entries()]
    .map(([label, players]) => ({
      meta: clusterMeta(label),
      players: [...players].sort((a, b) => b.mvp_score - a.mvp_score),
    }))
    .sort((a, b) => clusterIndex(a.meta.key) - clusterIndex(b.meta.key) || a.meta.name.localeCompare(b.meta.name))
})

const maxClusterSize = computed(() => Math.max(1, ...clusters.value.map(c => c.players.length)))

const topN = ref(maxClusterSize.value)
watch(maxClusterSize, (size) => {
  if (topN.value > size) topN.value = size
})

// The set of tickers the slider keeps (top N rank within each cluster).
const sliderKept = (n: number): Set<string> => {
  const set = new Set<string>()
  for (const cluster of clusters.value) {
    cluster.players.forEach((p, i) => {
      if (i < n) set.add(p.ticker)
    })
  }
  return set
}

const applyTopN = (n: number) => {
  topN.value = n
  roster.team = [...sliderKept(n)]
}

const sliderModel = computed({
  get: () => topN.value,
  set: (v: number) => applyTopN(Math.min(maxClusterSize.value, Math.max(1, v))),
})

// Players whose current state differs from what the slider would impose.
const overrides = computed(() => {
  const kept = sliderKept(topN.value)
  return new Set(
    roster.players
      .filter(p => kept.has(p.ticker) !== roster.isOnTeam(p.ticker))
      .map(p => p.ticker),
  )
})

const selectedCount = computed(() => roster.includedPlayers.length)
const avgMvp = computed(() => {
  const list = roster.includedPlayers
  if (!list.length) return 0
  return list.reduce((a, b) => a + b.mvp_score, 0) / list.length
})

const onTeamInCluster = (key: string) =>
  roster.includedPlayers.filter(p => clusterMeta(p.cluster_label).key === key).length
</script>

<template>
  <EfCard padded>
    <div
      v-if="!roster.hasPlayers"
      class="py-10 text-center text-sm text-soft"
    >
      Draft some players to fill the board.
    </div>

    <template v-else>
      <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 class="font-display text-lg font-bold text-ink">
            Draft board
          </h2>
          <p class="mt-0.5 text-sm text-soft">
            Drag the slider to cut the include line. Click a player to override.
          </p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
          <span class="ef-label rounded-lg bg-card-2 px-2.5 py-1.5">Top N: {{ topN }}</span>
          <span class="ef-label rounded-lg bg-card-2 px-2.5 py-1.5">{{ selectedCount }} / {{ roster.players.length }} on team</span>
          <span class="ef-label rounded-lg bg-card-2 px-2.5 py-1.5">Avg MVP {{ avgMvp.toFixed(1) }}</span>
        </div>
      </div>

      <!-- Slider -->
      <div class="mb-4 flex items-center gap-3">
        <span class="ef-label">Keep top</span>
        <input
          v-model.number="sliderModel"
          type="range"
          min="1"
          :max="maxClusterSize"
          step="1"
          class="ef-range flex-1"
        >
        <span class="ef-num w-6 text-lg font-bold text-ink">{{ topN }}</span>
      </div>

      <!-- Cluster columns -->
      <div class="flex gap-3 overflow-x-auto pb-2">
        <div
          v-for="cluster in clusters"
          :key="cluster.meta.key"
          class="min-w-[180px] flex-1 rounded-xl border border-hairline"
        >
          <div class="flex items-center justify-between gap-2 border-b border-hairline px-3 py-2">
            <span class="flex items-center gap-1.5">
              <span
                class="size-2.5 rounded-full"
                :style="{ backgroundColor: cluster.meta.color }"
              />
              <span class="text-sm font-semibold text-ink">{{ cluster.meta.name }}</span>
            </span>
            <span class="ef-num text-xs text-faint">{{ onTeamInCluster(cluster.meta.key) }}/{{ cluster.players.length }}</span>
          </div>
          <div class="space-y-1 p-2">
            <button
              v-for="p in cluster.players"
              :key="p.ticker"
              type="button"
              class="relative flex w-full items-center justify-between gap-2 rounded-lg border px-2.5 py-1.5 text-left transition-colors"
              :class="p.onTeam
                ? 'border-sage/40 bg-sage-soft/50 text-ink'
                : 'border-hairline bg-card-2 text-faint'"
              @click="roster.toggleTeam(p.ticker)"
            >
              <span class="ef-num min-w-0 truncate text-sm font-semibold">{{ p.ticker }}</span>
              <span class="flex shrink-0 items-center gap-1.5">
                <span
                  class="ef-num rounded px-1.5 py-0.5 text-[11px] font-medium"
                  :class="mvpTierClasses(p.mvp_score)"
                >{{ Math.round(p.mvp_score) }}</span>
                <span
                  v-if="overrides.has(p.ticker)"
                  class="size-2 rounded-full bg-gold"
                  title="Manual override"
                />
              </span>
            </button>
          </div>
        </div>
      </div>
    </template>
  </EfCard>
</template>
