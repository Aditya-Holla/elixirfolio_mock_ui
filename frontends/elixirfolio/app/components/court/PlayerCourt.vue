<script setup lang="ts">
// A 2x2 offense/defense court. Players are bubbles sized by MVP and colored by
// cluster. Click selects a player. When `dimMode` is 'offTeam' (the Build
// screen), candidates not on the team are faded; on the Draft screen all
// candidates show solid.
const props = withDefaults(defineProps<{ dimMode?: 'none' | 'offTeam' }>(), {
  dimMode: 'none',
})

const roster = useRosterStore()

const dimRef = computed(() =>
  props.dimMode === 'offTeam'
    ? roster.players.filter(p => !p.onTeam).map(p => p.ticker)
    : [],
)
const bundleRef = computed(() => roster.bundle)
const court = usePlayerCourt(bundleRef, dimRef)

// Clusters present, for the legend (color plus friendly role name, never the
// raw cluster id).
const legend = computed(() => {
  const labels = new Set((roster.bundle?.players ?? []).map(p => p.cluster_label))
  return [...labels]
    .map(l => clusterMeta(l))
    .filter((m, i, arr) => arr.findIndex(x => x.key === m.key) === i)
    .sort((a, b) => a.name.localeCompare(b.name))
})

const hasPartial = computed(() => (roster.bundle?.players ?? []).some(p => p.partial_history))

const onPointClick = (ticker: string) => roster.select(ticker)
</script>

<template>
  <EfCard padded>
    <div class="mb-4 flex items-start justify-between gap-4">
      <div>
        <h2 class="font-display text-xl font-bold text-ink">
          The court
        </h2>
        <p class="mt-1 text-sm text-soft">
          Where each player earns its keep. Up the court adds to returns, across cushions losses.
        </p>
      </div>
      <span
        v-if="roster.source === 'mock'"
        class="rounded-full bg-[#eceadf] px-2.5 py-1 text-xs text-soft"
        title="The live engine was not reachable, so these scores are illustrative."
      >
        Sample scores
      </span>
    </div>

    <!-- Empty state -->
    <div
      v-if="!roster.hasPlayers"
      class="flex h-[420px] flex-col items-center justify-center rounded-xl border border-dashed border-hairline text-center"
    >
      <span class="i-lucide-users size-8 text-faint" />
      <p class="mt-3 font-display text-lg text-ink">
        Draft your first player
      </p>
      <p class="mt-1 max-w-xs text-sm text-soft">
        Search for a stock, ETF, bond, or commodity above. Darwin scores it and plots it here.
      </p>
    </div>

    <!-- Loading the first analysis -->
    <div
      v-else-if="roster.analyzing && !roster.bundle"
      class="flex h-[420px] flex-col items-center justify-center text-center"
    >
      <span class="i-lucide-loader-circle size-7 animate-spin text-sage" />
      <p class="mt-3 text-sm text-soft">
        Darwin is analyzing your roster.
      </p>
    </div>

    <template v-else>
      <CourtPlot
        :key="roster.tickers.length"
        :data="court.data"
        :layout="court.layout"
        @point-click="onPointClick"
      />

      <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2">
        <div
          v-for="m in legend"
          :key="m.key"
          class="flex items-center gap-1.5 text-xs text-soft"
        >
          <span
            class="size-2.5 rounded-full"
            :style="{ backgroundColor: m.color }"
          />
          {{ m.name }}
        </div>
        <div
          v-if="hasPartial"
          class="flex items-center gap-1.5 text-xs text-faint"
        >
          <span class="size-2.5 rounded-full border-2 border-faint bg-transparent" />
          Thinner price history
        </div>
      </div>
    </template>
  </EfCard>
</template>
