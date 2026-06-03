<script setup lang="ts">
// The Inspo Board: your ongoing scouting list and the place you add anyone to the
// draft. Source candidates from any source (the gurus' 13F filings, ETFs as
// gurus, curated watchlists, manual), filter by theme or status, and read each
// player's stats. Everything here is the pool; you field a team on Build.
const roster = useRosterStore()
const portfolio = usePortfolioStore()
const inspo = useInspo()

const search = ref('')
const filter = ref<{ kind: 'all' | 'theme' | 'status', value: string }>({ kind: 'all', value: '' })
const sortBy = ref<'recent' | 'mvp' | 'name'>('recent')
const showAdd = ref(false)

// Build a display card for every drafted candidate.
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
    reviewNote: p.mvp_score < 52 ? 'underperforming · cut?' : 'strong · promote?',
  }
}))

// Themes present, with counts.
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

const reviewItems = computed(() => allCards.value.filter(c => c.status === 'review'))

// Current roster (on team) with weights if the team has been coached.
const currentRoster = computed(() => {
  const weights = new Map((portfolio.model?.lineup ?? []).map(l => [l.ticker, l.weight]))
  return roster.includedPlayers
    .map(p => ({ player: p, weight: weights.get(p.ticker) ?? null }))
    .sort((a, b) => (b.weight ?? 0) - (a.weight ?? 0) || b.player.mvp_score - a.player.mvp_score)
})

const headingLabel = computed(() => {
  if (filter.value.kind === 'theme') return themeCounts.value.find(t => t.key === filter.value.value)?.name ?? 'All inspos'
  if (filter.value.kind === 'status') return { roster: 'On roster now', review: 'Up for next review', tracking: 'Just tracking' }[filter.value.value] ?? 'All inspos'
  return 'All inspos'
})

const selected = computed(() => roster.selectedPlayer)
const openCard = (ticker: string) => roster.select(ticker)
const closeCard = () => roster.select(null)
</script>

<template>
  <div class="px-8 py-6">
    <!-- Board header with tracking stats -->
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl font-bold text-ink">
          Inspo Board
        </h1>
        <p class="ef-label mt-1">
          Your ongoing scouting list
        </p>
      </div>
      <div class="flex items-center gap-6">
        <div class="text-center">
          <p class="ef-num text-xl font-bold text-ink">
            {{ counts.tracked }}
          </p>
          <p class="ef-label">
            Tracked
          </p>
        </div>
        <div class="text-center">
          <p class="ef-num text-xl font-bold text-sage-deep">
            {{ counts.roster }}
          </p>
          <p class="ef-label">
            On roster
          </p>
        </div>
        <div class="text-center">
          <p class="ef-num text-xl font-bold text-loss">
            {{ counts.review }}
          </p>
          <p class="ef-label">
            Up for review
          </p>
        </div>
        <span class="flex items-center gap-1.5 rounded-full bg-sage-soft px-3 py-1.5 text-xs font-medium text-sage-deep">
          <span class="size-1.5 rounded-full bg-sage" />
          Next annual cuts in 142 days
        </span>
      </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[200px_minmax(0,1fr)_300px]">
      <!-- Left filter rail -->
      <aside class="space-y-5">
        <div class="flex items-center gap-2 rounded-xl border border-hairline bg-card px-3 py-2">
          <span class="i-lucide-search size-4 text-faint" />
          <input
            v-model="search"
            type="text"
            placeholder="Search ticker or theme..."
            class="w-full bg-transparent text-sm text-ink outline-none placeholder:text-faint"
          >
        </div>

        <div>
          <p class="ef-label mb-2">
            Themes
          </p>
          <button
            type="button"
            class="flex w-full items-center justify-between rounded-lg px-2 py-1.5 text-sm transition-colors"
            :class="filter.kind === 'all' ? 'bg-sage text-white' : 'text-soft hover:bg-card-2'"
            @click="filter = { kind: 'all', value: '' }"
          >
            All inspos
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
        </div>

        <div>
          <p class="ef-label mb-2">
            Status
          </p>
          <button
            v-for="s in [{ k: 'roster', l: 'On roster now', c: counts.roster }, { k: 'review', l: 'Up for next review', c: counts.review }, { k: 'tracking', l: 'Just tracking', c: counts.tracking }]"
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

      <!-- Center: cards -->
      <div>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
          <h2 class="font-display text-xl font-bold text-ink">
            {{ headingLabel }}
            <span class="ml-1 text-sm font-normal text-faint">{{ filtered.length }} tracked across {{ themeCounts.length }} themes</span>
          </h2>
          <div class="flex items-center gap-2">
            <select
              v-model="sortBy"
              class="rounded-lg border border-hairline bg-card px-2.5 py-1.5 text-sm text-soft outline-none"
            >
              <option value="recent">
                Sort: Recently added
              </option>
              <option value="mvp">
                Sort: MVP score
              </option>
              <option value="name">
                Sort: Ticker
              </option>
            </select>
            <button
              type="button"
              class="flex items-center gap-1.5 rounded-lg bg-sage px-3 py-1.5 text-sm font-medium text-white hover:bg-sage-deep"
              @click="showAdd = true"
            >
              <span class="i-lucide-plus size-4" />
              Add stock
            </button>
          </div>
        </div>

        <div
          v-if="!filtered.length"
          class="rounded-2xl border border-dashed border-hairline py-16 text-center"
        >
          <p class="text-sm text-soft">
            {{ roster.hasPlayers ? 'Nothing matches that filter.' : 'Your scouting list is empty. Add a stock from any source to begin.' }}
          </p>
          <button
            type="button"
            class="mt-3 rounded-lg bg-sage px-4 py-2 text-sm font-medium text-white hover:bg-sage-deep"
            @click="showAdd = true"
          >
            Add stock
          </button>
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
            :class="c.status === 'roster' ? 'border-sage/50' : 'border-hairline'"
            @click="openCard(c.player.ticker)"
          >
            <div class="flex items-start justify-between">
              <div>
                <span class="ef-num font-bold text-ink">{{ c.player.ticker }}</span>
                <p class="truncate text-xs text-faint">
                  {{ c.player.fullName }}
                </p>
              </div>
              <span
                class="rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide"
                :class="{
                  'bg-sage-soft text-sage-deep': c.status === 'roster',
                  'bg-[#fce9e6] text-loss': c.status === 'review',
                  'bg-card-2 text-faint': c.status === 'tracking',
                }"
              >
                {{ c.status === 'roster' ? 'On roster' : c.status === 'review' ? 'Up for review' : 'Tracking' }}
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
              <span class="text-[11px] text-faint">{{ c.theme.name }} · {{ c.months }}mo tracked</span>
              <span class="text-xs text-soft">Rating <span class="font-bold text-ink">{{ c.rating }}</span></span>
            </div>
          </button>
        </div>
      </div>

      <!-- Right rail -->
      <aside class="space-y-5">
        <EfCard padded>
          <div class="flex items-center justify-between">
            <h3 class="font-display text-base font-bold text-ink">
              Current roster
            </h3>
            <span class="ef-label">{{ currentRoster.length }} stocks</span>
          </div>
          <div
            v-if="!currentRoster.length"
            class="py-4 text-center text-xs text-soft"
          >
            No one fielded yet. Add candidates to your team on Build.
          </div>
          <ul
            v-else
            class="mt-2 space-y-1.5"
          >
            <li
              v-for="r in currentRoster"
              :key="r.player.ticker"
              class="flex items-center justify-between gap-2"
            >
              <span class="flex items-center gap-2">
                <RoleBadge :player="r.player" />
                <span class="ef-num text-sm font-semibold text-ink">{{ r.player.ticker }}</span>
              </span>
              <span
                v-if="r.weight != null"
                class="ef-num text-sm text-soft"
              >{{ pct1(r.weight) }}</span>
              <span
                v-else
                class="ef-label"
              >on team</span>
            </li>
          </ul>
          <UButton
            to="/build"
            color="neutral"
            variant="outline"
            block
            size="sm"
            class="mt-3"
          >
            Manage team
          </UButton>
        </EfCard>

        <EfCard padded>
          <div class="flex items-center justify-between">
            <h3 class="font-display text-base font-bold text-ink">
              Up for next annual review
            </h3>
            <span class="rounded bg-[#fce9e6] px-1.5 py-0.5 text-[10px] font-semibold text-loss">{{ reviewItems.length }}</span>
          </div>
          <div
            v-if="!reviewItems.length"
            class="py-4 text-center text-xs text-soft"
          >
            Nothing flagged. Your scouting list looks healthy.
          </div>
          <ul
            v-else
            class="mt-2 space-y-2"
          >
            <li
              v-for="c in reviewItems.slice(0, 6)"
              :key="c.player.ticker"
              class="flex items-center justify-between gap-2 text-sm"
            >
              <span class="ef-num font-semibold text-ink">{{ c.player.ticker }}</span>
              <span class="text-xs text-faint">{{ c.reviewNote }}</span>
            </li>
          </ul>
          <NuxtLink
            v-if="reviewItems.length"
            to="/annual-review"
            class="mt-3 block text-center text-sm text-sage-deep hover:text-sage"
          >
            Go to annual review
          </NuxtLink>
        </EfCard>
      </aside>
    </div>

    <!-- Add stock drawer -->
    <div
      v-if="showAdd"
      class="fixed inset-0 z-50 flex justify-end bg-ink/30"
      @click.self="showAdd = false"
    >
      <div class="h-full w-full max-w-md overflow-y-auto bg-paper p-6 shadow-2xl">
        <div class="mb-4 flex items-center justify-between">
          <h2 class="font-display text-xl font-bold text-ink">
            Add to your scouting list
          </h2>
          <button
            type="button"
            class="rounded-lg p-1.5 text-faint hover:bg-card-2 hover:text-ink"
            @click="showAdd = false"
          >
            <span class="i-lucide-x size-5" />
          </button>
        </div>
        <p class="mb-4 text-sm text-soft">
          Draft from any source: a guru's 13F filing, a strategy ETF, a curated
          watchlist, or by hand.
        </p>
        <AddDraftPick />
        <NuxtLink
          to="/hall-of-fame"
          class="mt-4 flex items-center justify-center gap-1.5 text-sm text-sage-deep hover:text-sage"
        >
          <span class="i-lucide-trophy size-4" />
          Browse the Hall of Fame
        </NuxtLink>
      </div>
    </div>

    <!-- Player stats modal -->
    <div
      v-if="selected"
      class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-ink/30 p-6"
      @click.self="closeCard"
    >
      <div class="w-full max-w-lg">
        <PlayerAnalysisCard />
        <button
          type="button"
          class="mt-3 w-full rounded-xl border border-hairline bg-card py-2.5 text-sm text-soft hover:bg-card-2"
          @click="closeCard"
        >
          Close
        </button>
      </div>
    </div>
  </div>
</template>
