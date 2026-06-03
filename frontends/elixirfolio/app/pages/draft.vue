<script setup lang="ts">
// The Draft. Gather candidates from any source: the gurus' 13F filings, a
// committee consensus, strategy ETFs, curated watchlists, or by hand. Everything
// you add lands in your pool. Evaluate them on the board or court and read their
// stats. Deciding who actually makes the team happens on the next screen.
const roster = useRosterStore()

type DraftView = 'board' | 'court' | 'table'
const view = ref<DraftView>('board')

const views: Array<{ key: DraftView, label: string, icon: string }> = [
  { key: 'board', label: 'Board', icon: 'i-lucide-layout-grid' },
  { key: 'court', label: 'Court', icon: 'i-lucide-scatter-chart' },
  { key: 'table', label: 'Table', icon: 'i-lucide-table' },
]
</script>

<template>
  <div class="px-8 py-8">
    <header class="mb-6">
      <h1 class="font-display text-3xl font-bold text-ink">
        Draft your players
      </h1>
      <p class="mt-1.5 max-w-2xl text-soft">
        Scout candidates from anywhere: the gurus' filings, a strategy ETF, a curated
        watchlist, or a ticker you type in yourself. Add the ones you believe in to
        your pool. You will pick who makes the team next.
      </p>
    </header>

    <div class="grid grid-cols-1 gap-8 xl:grid-cols-[minmax(0,1fr)_400px]">
      <!-- Main column -->
      <div class="space-y-5">
        <AddDraftPick class="ef-reveal ef-reveal-1" />

        <PlayerAnalysisCard class="ef-reveal ef-reveal-2" />

        <div class="flex items-center gap-1 rounded-xl border border-hairline bg-card p-1">
          <button
            v-for="v in views"
            :key="v.key"
            type="button"
            class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-sm transition-colors"
            :class="view === v.key ? 'bg-sage-soft font-medium text-sage-deep' : 'text-soft hover:text-ink'"
            @click="view = v.key"
          >
            <span :class="[v.icon, 'size-4']" />
            {{ v.label }}
          </button>
        </div>

        <div class="ef-reveal ef-reveal-3">
          <TeamBoard v-if="view === 'board'" />
          <PlayerCourt v-else-if="view === 'court'" />
          <AdvancedTable v-else />
        </div>
      </div>

      <!-- Right rail -->
      <aside class="space-y-5">
        <RosterRail class="ef-reveal ef-reveal-1" />

        <EfCard
          tone="forest"
          padded
          class="ef-reveal ef-reveal-2"
        >
          <h3 class="font-display text-lg font-bold text-white">
            Happy with your pool?
          </h3>
          <p class="mt-1.5 text-sm leading-relaxed text-white/70">
            You have drafted {{ roster.tickers.length }} candidate{{ roster.tickers.length === 1 ? '' : 's' }}.
            Next, decide who actually earns a spot on your team.
          </p>
          <UButton
            to="/build"
            color="primary"
            size="lg"
            block
            class="mt-4"
            :disabled="!roster.hasPlayers"
          >
            Build your team
          </UButton>
        </EfCard>
      </aside>
    </div>
  </div>
</template>
