<script setup lang="ts">
// The Board: scouting and roster in one place, organized by category. Each
// category shows the players you have drafted in it plus fresh ideas you can add,
// so the inspo board and the draft board are the same surface with the same
// categories. Click a player to read its stats; bench or add with one tap.
const roster = useRosterStore()
const universe = useTickerUniverse()

const categories = computed(() => {
  const drafted = new Set(roster.tickers.map(t => t.ticker))
  return CLUSTER_PALETTE.map((cat) => {
    const players = roster.players
      .filter(p => clusterMeta(p.cluster_label).key === cat.key)
      .sort((a, b) => b.mvp_score - a.mvp_score)
    const ideas = universe.all
      .filter(a => clusterMeta(a.cluster).key === cat.key && !drafted.has(a.ticker))
      .slice(0, 6)
    return { ...cat, players, ideas }
  }).filter(c => c.players.length || c.ideas.length)
})

const onTeamCount = (key: string) =>
  roster.includedPlayers.filter(p => clusterMeta(p.cluster_label).key === key).length
</script>

<template>
  <EfCard padded>
    <div class="mb-4">
      <h2 class="font-display text-xl font-bold text-ink">
        The board
      </h2>
      <p class="mt-1 text-sm text-soft">
        Your team and fresh ideas, side by side, grouped by how each asset behaves.
        Tap a player to read its stats, or add an idea to draft it.
      </p>
    </div>

    <div
      v-if="!categories.length"
      class="py-10 text-center text-sm text-soft"
    >
      Add a player to start filling the board.
    </div>

    <div
      v-else
      class="grid grid-cols-1 gap-4 md:grid-cols-2 2xl:grid-cols-3"
    >
      <div
        v-for="cat in categories"
        :key="cat.key"
        class="rounded-xl border border-hairline p-3.5"
      >
        <div class="mb-2.5 flex items-center gap-2">
          <span
            class="size-2.5 rounded-full"
            :style="{ backgroundColor: cat.color }"
          />
          <span class="text-sm font-semibold text-ink">{{ cat.name }}</span>
          <span
            v-if="onTeamCount(cat.key)"
            class="ml-auto rounded-full bg-sage-soft px-2 py-0.5 text-[10px] font-medium text-sage-deep"
          >{{ onTeamCount(cat.key) }} on team</span>
        </div>

        <!-- Your players in this category -->
        <ul
          v-if="cat.players.length"
          class="space-y-1"
        >
          <li
            v-for="p in cat.players"
            :key="p.ticker"
            class="flex items-center gap-2 rounded-lg px-1.5 py-1.5 transition-colors hover:bg-card-2"
            :class="{ 'opacity-45': p.isExcluded }"
          >
            <button
              type="button"
              class="flex min-w-0 flex-1 items-center gap-2 text-left"
              @click="roster.select(p.ticker)"
            >
              <span
                class="ef-num text-sm font-semibold text-ink"
                :class="{ 'line-through': p.isExcluded }"
              >{{ p.ticker }}</span>
              <RoleBadge :player="p" />
              <span
                class="ef-num ml-auto rounded px-1.5 py-0.5 text-[11px] font-medium"
                :class="mvpTierClasses(p.mvp_score)"
              >{{ Math.round(p.mvp_score) }}</span>
            </button>
            <button
              type="button"
              class="shrink-0 rounded p-1 text-faint hover:text-ink"
              :title="p.isExcluded ? 'Add back to team' : 'Bench'"
              @click="roster.toggleExcluded(p.ticker)"
            >
              <span
                class="size-4"
                :class="p.isExcluded ? 'i-lucide-rotate-ccw' : 'i-lucide-circle-minus'"
              />
            </button>
          </li>
        </ul>

        <!-- Ideas to add -->
        <div v-if="cat.ideas.length">
          <p class="ef-label mt-3 mb-1.5">
            Ideas
          </p>
          <div class="flex flex-wrap gap-1.5">
            <button
              v-for="a in cat.ideas"
              :key="a.ticker"
              type="button"
              class="ef-num flex items-center gap-1 rounded-lg border border-hairline px-2 py-1 text-xs text-ink transition-colors hover:border-sage hover:bg-sage-soft"
              :title="a.name"
              @click="roster.addTicker(a.ticker, a.name)"
            >
              <span class="i-lucide-plus size-3" />
              {{ a.ticker }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </EfCard>
</template>
