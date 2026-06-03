<script setup lang="ts">
// The draft board. Players grouped into cluster columns, each ranked by MVP. The
// Top-N slider includes the top N in every cluster and benches the rest; clicking
// a player overrides the slider for that one (marked with an override dot).
// Foundation (anchor) players are starred. Mirrors the website's draft board.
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
    .sort((a, b) => a.meta.name.localeCompare(b.meta.name))
})

const maxClusterSize = computed(() => Math.max(1, ...clusters.value.map(c => c.players.length)))

const topN = ref(99)

// Initialise the slider to include everyone once players load.
watch(maxClusterSize, (size) => {
  if (topN.value > size) topN.value = size
}, { immediate: true })

// The set of tickers the slider would bench at a given N (rank beyond N in cluster).
const sliderBenched = (n: number): Set<string> => {
  const set = new Set<string>()
  for (const cluster of clusters.value) {
    cluster.players.forEach((p, i) => {
      if (i >= n) set.add(p.ticker)
    })
  }
  return set
}

const applyTopN = (n: number) => {
  topN.value = n
  roster.excluded = [...sliderBenched(n)]
}

// Tickers whose current state differs from what the slider would impose.
const overrides = computed(() => {
  const sliderSet = sliderBenched(topN.value)
  return new Set(
    roster.players
      .filter(p => sliderSet.has(p.ticker) !== roster.isExcluded(p.ticker))
      .map(p => p.ticker),
  )
})

const sliderModel = computed({
  get: () => topN.value,
  set: (v: number) => applyTopN(Math.min(maxClusterSize.value, Math.max(1, v))),
})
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
      <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 class="font-display text-lg font-medium text-ink">
            Draft board
          </h2>
          <p class="mt-0.5 text-sm text-soft">
            Keep the best of each cluster. Drag the slider, or click a player to override.
          </p>
        </div>
        <div class="flex items-center gap-3">
          <span class="text-sm text-soft">Keep top</span>
          <input
            v-model.number="sliderModel"
            type="range"
            min="1"
            :max="maxClusterSize"
            step="1"
            class="ef-range w-40"
          >
          <span class="w-6 font-display text-lg text-ink">{{ topN }}</span>
        </div>
      </div>

      <div class="flex gap-4 overflow-x-auto pb-2">
        <div
          v-for="cluster in clusters"
          :key="cluster.meta.key"
          class="min-w-[180px] flex-1"
        >
          <div class="mb-2 flex items-center gap-2">
            <span
              class="size-2.5 rounded-full"
              :style="{ backgroundColor: cluster.meta.color }"
            />
            <span class="text-sm font-medium text-ink">{{ cluster.meta.name }}</span>
          </div>
          <div class="space-y-1.5">
            <button
              v-for="p in cluster.players"
              :key="p.ticker"
              type="button"
              class="relative flex w-full items-center justify-between gap-2 rounded-lg border px-2.5 py-2 text-left transition-colors"
              :class="p.isExcluded
                ? 'border-hairline bg-card-2 text-faint'
                : 'border-sage/40 bg-sage-soft/50 text-ink hover:border-sage'"
              @click="roster.toggleExcluded(p.ticker)"
            >
              <span class="flex min-w-0 items-center gap-1.5">
                <span
                  v-if="p.is_foundation"
                  class="i-lucide-star size-3.5 shrink-0 text-gold"
                  title="Foundation player"
                />
                <span
                  class="font-medium"
                  :class="{ 'line-through': p.isExcluded }"
                >{{ p.ticker }}</span>
              </span>
              <span class="flex items-center gap-1.5">
                <span
                  class="rounded px-1.5 py-0.5 text-xs font-medium"
                  :class="mvpTierClasses(p.mvp_score)"
                >{{ Math.round(p.mvp_score) }}</span>
                <!-- override dot -->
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
