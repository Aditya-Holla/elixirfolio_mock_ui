<script setup lang="ts">
// Your candidates: every drafted player (the pool), with its cluster color, name,
// and MVP badge. A check shows who is on the team; the toggle adds or removes.
// Clicking a row selects the player to read its stats.
const roster = useRosterStore()

const rows = computed(() => {
  // Sort by MVP within the bundle; tickers without scores yet show as pending.
  const scored = roster.players
  const scoredTickers = new Set(scored.map(p => p.ticker))
  const pendingRows = roster.tickers
    .filter(t => !scoredTickers.has(t.ticker))
    .map(t => ({ ticker: t.ticker, name: t.name, pending: true }))
  const scoredRows = [...scored]
    .sort((a, b) => b.mvp_score - a.mvp_score)
    .map(p => ({ player: p, pending: false }))
  return { pendingRows, scoredRows }
})
</script>

<template>
  <EfCard padded>
    <div class="flex items-center justify-between">
      <h3 class="font-display text-lg font-bold text-ink">
        Your candidates
      </h3>
      <span class="text-xs text-faint">{{ roster.tickers.length }} drafted · {{ roster.includedPlayers.length }} on team</span>
    </div>

    <div
      v-if="!roster.hasPlayers"
      class="py-6 text-center text-sm text-soft"
    >
      No players yet. Draft your first from any source.
    </div>

    <ul
      v-else
      class="mt-3 space-y-1"
    >
      <li
        v-for="row in rows.scoredRows"
        :key="row.player!.ticker"
        class="flex items-center gap-1 rounded-lg pr-1 transition-colors"
        :class="{ 'bg-sage-soft': roster.selected === row.player!.ticker }"
      >
        <button
          type="button"
          class="flex min-w-0 flex-1 items-center justify-between gap-3 rounded-lg px-2 py-2 text-left transition-colors hover:bg-card-2"
          @click="roster.select(row.player!.ticker)"
        >
          <span class="flex min-w-0 items-center gap-2.5">
            <span
              class="size-2.5 shrink-0 rounded-full"
              :style="{ backgroundColor: clusterColor(row.player!.cluster_label) }"
            />
            <span class="min-w-0">
              <span class="ef-num font-semibold text-ink">{{ row.player!.ticker }}</span>
              <span class="block truncate text-xs text-faint">{{ row.player!.fullName }}</span>
            </span>
          </span>
          <span class="flex shrink-0 items-center gap-2">
            <RoleBadge :player="row.player!" />
            <span
              class="ef-num rounded-md px-2 py-0.5 text-xs font-medium"
              :class="mvpTierClasses(row.player!.mvp_score)"
            >
              {{ Math.round(row.player!.mvp_score) }}
            </span>
          </span>
        </button>
        <button
          type="button"
          class="shrink-0 rounded p-1.5"
          :class="row.player!.onTeam ? 'text-sage-deep' : 'text-faint hover:text-sage-deep'"
          :title="row.player!.onTeam ? 'On the team. Remove.' : 'Add to team'"
          @click="roster.toggleTeam(row.player!.ticker)"
        >
          <span
            class="size-4"
            :class="row.player!.onTeam ? 'i-lucide-check-circle-2' : 'i-lucide-circle-plus'"
          />
        </button>
      </li>

      <li
        v-for="row in rows.pendingRows"
        :key="row.ticker"
        class="flex items-center justify-between gap-3 rounded-lg px-2 py-2"
      >
        <span class="flex items-center gap-2.5">
          <span class="size-2.5 shrink-0 rounded-full bg-hairline" />
          <span class="font-medium text-ink">{{ row.ticker }}</span>
        </span>
        <span class="flex items-center gap-1.5 text-xs text-soft">
          <span class="i-lucide-loader-circle size-3.5 animate-spin text-sage" />
          analyzing
        </span>
      </li>
    </ul>
  </EfCard>
</template>
