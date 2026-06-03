<script setup lang="ts">
// Build your team: one workspace. A big search/add up top, the scouting board
// (cards or court) and the backtest filling the wide main column at the bottom,
// and the review-and-assemble rail on the right (player stats you review before
// adding, the lineup/bench team sheet, balance, and lock-in).
const roster = useRosterStore()
const inspo = useInspo()

const themeFilter = ref('all')
const statusFilter = ref('all')
const sortBy = ref<'recent' | 'mvp' | 'name'>('recent')
const view = ref<'cards' | 'court' | 'board'>('cards')

const allCards = computed(() => roster.players.map((p, i) => {
  const change = inspo.mockDayChange(p.ticker)
  const review = (p.mvp_score < 52) || (!p.onTeam && p.mvp_score >= 70)
  return {
    player: p,
    order: i,
    theme: inspo.themeOf(p.ticker),
    price: inspo.mockPrice(p.ticker),
    change,
    rating: inspo.ratingLetter(p.mvp_score),
    months: inspo.monthsTracked(p.ticker),
    spark: inspo.sparkValues(p.ticker, p.cagr),
    status: p.onTeam ? 'roster' : (review ? 'review' : 'tracking'),
  }
}))

const themeOptions = computed(() => {
  const map = new Map<string, { name: string, count: number }>()
  for (const c of allCards.value) {
    const cur = map.get(c.theme.key) ?? { name: c.theme.name, count: 0 }
    cur.count++
    map.set(c.theme.key, cur)
  }
  return [...map.entries()].map(([key, v]) => ({ key, ...v })).sort((a, b) => b.count - a.count)
})

const counts = computed(() => ({
  tracked: allCards.value.length,
  roster: allCards.value.filter(c => c.status === 'roster').length,
}))

const filtered = computed(() => {
  let rows = allCards.value
  if (themeFilter.value !== 'all') rows = rows.filter(c => c.theme.key === themeFilter.value)
  if (statusFilter.value !== 'all') rows = rows.filter(c => c.status === statusFilter.value)
  const sorted = [...rows]
  if (sortBy.value === 'mvp') sorted.sort((a, b) => b.player.mvp_score - a.player.mvp_score)
  else if (sortBy.value === 'name') sorted.sort((a, b) => a.player.ticker.localeCompare(b.player.ticker))
  else sorted.sort((a, b) => b.order - a.order)
  return sorted
})

const openCard = (ticker: string) => roster.select(roster.selected === ticker ? null : ticker)
</script>

<template>
  <div class="px-8 py-6">
    <!-- Header -->
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl font-bold text-ink">
          Build your team
        </h1>
        <p class="mt-1 max-w-2xl text-sm text-soft">
          Scout from any source, review each player's stats before you add it, then
          assemble the team Darwin will coach.
        </p>
      </div>
      <div class="flex items-center gap-6">
        <div class="text-center">
          <p class="ef-num text-xl font-bold text-ink">
            {{ counts.tracked }}
          </p>
          <p class="ef-label">
            Scouted
          </p>
        </div>
        <div class="text-center">
          <p class="ef-num text-xl font-bold text-sage-deep">
            {{ counts.roster }}
          </p>
          <p class="ef-label">
            On team
          </p>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
      <!-- Main column: add, review, board, backtest -->
      <div class="space-y-6">
        <!-- Add players: big and prominent, at the top of the workspace -->
        <AddDraftPick />

        <!-- Scouting report: review a player's stats before adding it -->
        <div v-if="roster.selectedPlayer">
          <p class="ef-label mb-1.5">
            Scouting report
          </p>
          <PlayerAnalysisCard />
        </div>
        <div
          v-else-if="roster.hasPlayers"
          class="flex items-center gap-2.5 rounded-xl border border-dashed border-hairline bg-card-2 px-4 py-3 text-sm text-soft"
        >
          <span class="i-lucide-mouse-pointer-click size-4 text-sage-deep" />
          Click a player on your board to scout its full stats before you add it to the team.
        </div>

        <div>
          <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display text-lg font-bold text-ink">
              Your scouting board
              <span class="ml-1 text-sm font-normal text-faint">{{ filtered.length }} scouted</span>
            </h2>
            <div class="flex flex-wrap items-center gap-2">
              <select
                v-model="themeFilter"
                class="rounded-lg border border-hairline bg-card px-2.5 py-1.5 text-sm text-soft outline-none"
              >
                <option value="all">
                  All themes
                </option>
                <option
                  v-for="t in themeOptions"
                  :key="t.key"
                  :value="t.key"
                >
                  {{ t.name }} ({{ t.count }})
                </option>
              </select>
              <select
                v-model="statusFilter"
                class="rounded-lg border border-hairline bg-card px-2.5 py-1.5 text-sm text-soft outline-none"
              >
                <option value="all">
                  Any status
                </option>
                <option value="roster">
                  On the team
                </option>
                <option value="tracking">
                  Just tracking
                </option>
                <option value="review">
                  Worth a look
                </option>
              </select>
              <div class="flex gap-1 rounded-lg border border-hairline bg-card p-1">
                <button
                  v-for="v in ['cards', 'court', 'board']"
                  :key="v"
                  type="button"
                  class="rounded-md px-2.5 py-1 text-xs font-medium capitalize transition-colors"
                  :class="view === v ? 'bg-sage-soft text-sage-deep' : 'text-soft hover:text-ink'"
                  @click="view = (v as 'cards' | 'court' | 'board')"
                >
                  {{ v }}
                </button>
              </div>
              <select
                v-if="view === 'cards'"
                v-model="sortBy"
                class="rounded-lg border border-hairline bg-card px-2.5 py-1.5 text-sm text-soft outline-none"
              >
                <option value="recent">
                  Recently added
                </option>
                <option value="mvp">
                  MVP score
                </option>
                <option value="name">
                  Ticker
                </option>
              </select>
            </div>
          </div>

          <!-- Empty -->
          <div
            v-if="!roster.hasPlayers"
            class="rounded-2xl border border-dashed border-hairline py-20 text-center"
          >
            <span class="i-lucide-radar mx-auto size-8 text-faint" />
            <p class="mx-auto mt-3 max-w-md text-sm text-soft">
              Your scouting board is empty. Add players from any source above: a
              guru's 13F filing, a strategy ETF, a watchlist, or by hand.
            </p>
          </div>

          <!-- Court -->
          <PlayerCourt
            v-else-if="view === 'court'"
            dim-mode="offTeam"
          />

          <!-- Draft board with the Top-N slider -->
          <DraftBoard v-else-if="view === 'board'" />

          <!-- Cards -->
          <div
            v-else-if="!filtered.length"
            class="rounded-2xl border border-dashed border-hairline py-12 text-center text-sm text-soft"
          >
            Nothing matches that filter.
          </div>
          <div
            v-else
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 2xl:grid-cols-3"
          >
            <button
              v-for="c in filtered"
              :key="c.player.ticker"
              type="button"
              class="rounded-2xl border bg-card p-4 text-left transition-all hover:shadow-md"
              :class="roster.selected === c.player.ticker ? 'border-sage ring-1 ring-sage' : c.status === 'roster' ? 'border-sage/40' : 'border-hairline'"
              @click="openCard(c.player.ticker)"
            >
              <div class="flex items-start justify-between">
                <div class="min-w-0">
                  <span class="ef-num font-bold text-ink">{{ c.player.ticker }}</span>
                  <p class="truncate text-xs text-faint">
                    {{ c.player.fullName }}
                  </p>
                </div>
                <span
                  class="shrink-0 rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide"
                  :class="{
                    'bg-sage-soft text-sage-deep': c.status === 'roster',
                    'bg-[#fce9e6] text-loss': c.status === 'review',
                    'bg-card-2 text-faint': c.status === 'tracking',
                  }"
                >
                  {{ c.status === 'roster' ? 'On team' : c.status === 'review' ? 'Worth a look' : 'Tracking' }}
                </span>
              </div>
              <div class="mt-2 flex items-baseline gap-2">
                <span class="ef-num text-lg font-bold text-ink">{{ money(c.price, 2) }}</span>
                <span
                  class="ef-num text-sm font-medium"
                  :class="c.change >= 0 ? 'text-gain' : 'text-loss'"
                >{{ c.change >= 0 ? '+' : '' }}{{ pct1(c.change) }}</span>
              </div>
              <div class="mt-2">
                <Sparkline
                  :values="c.spark"
                  :up="c.change >= 0"
                />
              </div>
              <div class="mt-2 flex items-end justify-between border-t border-hairline pt-2">
                <span class="text-[11px] text-faint">{{ c.theme.name }} · {{ c.months }}mo</span>
                <span class="text-xs text-soft">Rating <span class="font-bold text-ink">{{ c.rating }}</span></span>
              </div>
              <p class="mt-2 text-center text-[11px] font-medium text-sage-deep">
                {{ roster.selected === c.player.ticker ? 'Reviewing in the report' : 'Click to review stats' }}
              </p>
            </button>
          </div>
        </div>

        <!-- Backtest: bigger, at the bottom with the board -->
        <BacktestPanel v-if="roster.hasTeam" />
      </div>

      <!-- Right: your team -->
      <aside class="space-y-5">
        <TeamSheet />
        <TeamBalance v-if="roster.hasTeam" />
        <LockInCard />
      </aside>
    </div>
  </div>
</template>
