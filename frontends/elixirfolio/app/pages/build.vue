<script setup lang="ts">
// Build your team: one workspace for the whole process. Scout candidates from any
// source (left), review each player's stats before you commit (center, the
// centerpiece), then assemble the lineup and watch the backtest respond (right).
const roster = useRosterStore()
const inspo = useInspo()

const search = ref('')
const filter = ref<{ kind: 'all' | 'theme' | 'status', value: string }>({ kind: 'all', value: '' })
const sortBy = ref<'recent' | 'mvp' | 'name'>('recent')
const view = ref<'cards' | 'court'>('cards')

// A display card for every drafted candidate (the pool).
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

const themeCounts = computed(() => {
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
  review: allCards.value.filter(c => c.status === 'review').length,
  tracking: allCards.value.filter(c => c.status === 'tracking').length,
}))

const filtered = computed(() => {
  const q = search.value.trim().toUpperCase()
  let rows = allCards.value
  if (filter.value.kind === 'theme') rows = rows.filter(c => c.theme.key === filter.value.value)
  else if (filter.value.kind === 'status') rows = rows.filter(c => c.status === filter.value.value)
  if (q) rows = rows.filter(c => c.player.ticker.includes(q) || (c.player.fullName || '').toUpperCase().includes(q) || c.theme.name.toUpperCase().includes(q))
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
        <span class="hidden items-center gap-1.5 rounded-full bg-sage-soft px-3 py-1.5 text-xs font-medium text-sage-deep sm:flex">
          <span class="size-1.5 rounded-full bg-sage" />
          Next annual cuts in 142 days
        </span>
      </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[300px_minmax(0,1fr)_360px]">
      <!-- Left: add from any source + filters -->
      <aside class="space-y-5">
        <AddDraftPick />

        <div class="flex items-center gap-2 rounded-xl border border-hairline bg-card px-3 py-2">
          <span class="i-lucide-search size-4 text-faint" />
          <input
            v-model="search"
            type="text"
            placeholder="Search ticker or theme..."
            class="w-full bg-transparent text-sm text-ink outline-none placeholder:text-faint"
          >
        </div>

        <div v-if="roster.hasPlayers">
          <p class="ef-label mb-2">
            Themes
          </p>
          <button
            type="button"
            class="flex w-full items-center justify-between rounded-lg px-2 py-1.5 text-sm transition-colors"
            :class="filter.kind === 'all' ? 'bg-sage text-white' : 'text-soft hover:bg-card-2'"
            @click="filter = { kind: 'all', value: '' }"
          >
            All scouted
            <span class="ef-num text-xs">{{ counts.tracked }}</span>
          </button>
          <button
            v-for="t in themeCounts"
            :key="t.key"
            type="button"
            class="flex w-full items-center justify-between rounded-lg px-2 py-1.5 text-sm transition-colors"
            :class="filter.kind === 'theme' && filter.value === t.key ? 'bg-sage-soft text-sage-deep' : 'text-soft hover:bg-card-2'"
            @click="filter = { kind: 'theme', value: t.key }"
          >
            {{ t.name }}
            <span class="ef-num text-xs text-faint">{{ t.count }}</span>
          </button>

          <p class="ef-label mb-2 mt-4">
            Status
          </p>
          <button
            v-for="s in [{ k: 'roster', l: 'On the team', c: counts.roster }, { k: 'review', l: 'Worth a look', c: counts.review }, { k: 'tracking', l: 'Just tracking', c: counts.tracking }]"
            :key="s.k"
            type="button"
            class="flex w-full items-center justify-between rounded-lg px-2 py-1.5 text-sm transition-colors"
            :class="filter.kind === 'status' && filter.value === s.k ? 'bg-sage-soft text-sage-deep' : 'text-soft hover:bg-card-2'"
            @click="filter = { kind: 'status', value: s.k }"
          >
            {{ s.l }}
            <span class="ef-num text-xs text-faint">{{ s.c }}</span>
          </button>
        </div>
      </aside>

      <!-- Center: review stats (centerpiece) + scouting board -->
      <div class="space-y-5">
        <!-- The scouting report: review before you add -->
        <div>
          <p class="ef-label mb-1.5">
            Scouting report
          </p>
          <PlayerAnalysisCard />
        </div>

        <!-- Scouting board -->
        <div>
          <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display text-lg font-bold text-ink">
              Your scouting board
              <span class="ml-1 text-sm font-normal text-faint">{{ filtered.length }} scouted</span>
            </h2>
            <div class="flex items-center gap-2">
              <div class="flex gap-1 rounded-lg border border-hairline bg-card p-1">
                <button
                  v-for="v in ['cards', 'court']"
                  :key="v"
                  type="button"
                  class="rounded-md px-2.5 py-1 text-xs font-medium capitalize transition-colors"
                  :class="view === v ? 'bg-sage-soft text-sage-deep' : 'text-soft hover:text-ink'"
                  @click="view = (v as 'cards' | 'court')"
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
            class="rounded-2xl border border-dashed border-hairline py-16 text-center"
          >
            <span class="i-lucide-radar mx-auto size-7 text-faint" />
            <p class="mt-3 text-sm text-soft">
              Your scouting board is empty. Add players from any source on the left:
              a guru's 13F filing, a strategy ETF, a watchlist, or by hand.
            </p>
          </div>

          <!-- Court -->
          <PlayerCourt
            v-else-if="view === 'court'"
            dim-mode="offTeam"
          />

          <!-- Cards -->
          <div
            v-else-if="!filtered.length"
            class="rounded-2xl border border-dashed border-hairline py-12 text-center text-sm text-soft"
          >
            Nothing matches that filter.
          </div>
          <div
            v-else
            class="grid grid-cols-1 gap-4 md:grid-cols-2 2xl:grid-cols-3"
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
                {{ roster.selected === c.player.ticker ? 'Reviewing above' : 'Click to review stats' }}
              </p>
            </button>
          </div>
        </div>
      </div>

      <!-- Right: your team -->
      <aside class="space-y-5">
        <TeamSheet />
        <TeamBalance v-if="roster.hasTeam" />
        <BacktestPanel v-if="roster.hasTeam" />
        <LockInCard />
      </aside>
    </div>
  </div>
</template>
