<script setup lang="ts">
// Inspo: the discovery page. Browse the universe by sector, by exchange, or by a
// guru's 13F filing, read each player's stats, and add to your team directly.
import { EXCHANGES } from '~/composables/useTickerUniverse'

const roster = useRosterStore()
const universe = useTickerUniverse()
const hof = useHallOfFame()
const inspo = useInspo()
const mock = useMockAnalytics()

const sectors = CLUSTER_PALETTE
const gurus = hof.list()

const facet = ref<{ kind: 'sector' | 'exchange' | 'guru', value: string }>({ kind: 'sector', value: sectors[0]!.key })
const search = ref('')

// The Hall of Fame list, filtered by the search so you can find an investor by name.
const filteredGurus = computed(() => {
  const q = search.value.trim().toLowerCase()
  if (!q) return gurus
  return gurus.filter(g => g.name.toLowerCase().includes(q) || g.firm.toLowerCase().includes(q))
})

// The raw {ticker, name} set for the active facet.
const sourceList = computed<RosterTicker[]>(() => {
  if (facet.value.kind === 'guru') {
    const inv = hof.get(facet.value.value)
    return inv ? inv.holdings.map(h => ({ ticker: h.ticker, name: h.name })) : []
  }
  let assets = universe.all
  if (facet.value.kind === 'sector') assets = assets.filter(a => clusterMeta(a.cluster).key === facet.value.value)
  else if (facet.value.kind === 'exchange') assets = assets.filter(a => universe.exchangeFor(a.ticker) === facet.value.value)
  return assets.map(a => ({ ticker: a.ticker, name: a.name }))
})

// Decorate each with a (deterministic) player + display info.
const items = computed(() => {
  const q = search.value.trim().toUpperCase()
  return sourceList.value
    .filter(a => !q || a.ticker.includes(q) || a.name.toUpperCase().includes(q))
    .map((a) => {
      const player = mock.buildPlayer(a.ticker, a.name)
      return {
        ticker: a.ticker,
        name: a.name,
        player,
        meta: clusterMeta(player.cluster_label),
        exchange: universe.exchangeFor(a.ticker),
        price: inspo.mockPrice(a.ticker),
        change: inspo.mockDayChange(a.ticker),
        rating: inspo.ratingLetter(player.mvp_score),
        onTeam: roster.isOnTeam(a.ticker),
      }
    })
    .sort((x, y) => y.player.mvp_score - x.player.mvp_score)
})

const selectedTicker = ref<string | null>(null)
// Always show stats for someone: the chosen player, or the top of the list.
const selected = computed(() => items.value.find(i => i.ticker === selectedTicker.value) ?? items.value[0] ?? null)
const pick = (ticker: string) => {
  selectedTicker.value = ticker
}

const sparkFor = (ticker: string, cagr: number) => inspo.sparkValues(ticker, cagr)

const addToTeam = (ticker: string, name: string) => {
  if (roster.isOnTeam(ticker)) roster.toggleTeam(ticker)
  else roster.draftToTeam(ticker, name)
}

const facetLabel = computed(() => {
  if (facet.value.kind === 'sector') return sectors.find(s => s.key === facet.value.value)?.name ?? 'All'
  if (facet.value.kind === 'exchange') return facet.value.value
  if (facet.value.kind === 'guru') return hof.get(facet.value.value)?.name ?? 'Guru'
  return 'All players'
})

const scoutingLine = (key: string, ticker: string) => {
  switch (key) {
    case 'GS': return `${ticker} is a growth engine. Here to push returns; sharper falls are the price.`
    case 'IA': return `${ticker} is an anchor. Steady, tends to keep paying while you wait.`
    case 'DP': return `${ticker} is pure cushion. Tends to hold up when your growth names fall.`
    default: return `${ticker} is a two-way player. Contributes on offense and defense.`
  }
}
</script>

<template>
  <div class="px-8 py-6">
    <header class="mb-5">
      <h1 class="font-display text-2xl font-bold text-ink">
        Inspiration
      </h1>
      <p class="mt-1 max-w-2xl text-sm text-soft">
        Discover players to add to your team. Browse by sector, by exchange, or by a
        guru's filing. Read the stats, add the ones you believe in.
      </p>
    </header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[210px_minmax(0,1fr)_400px]">
      <!-- Left: facets -->
      <aside class="space-y-5">
        <div class="flex items-center gap-2 rounded-xl border border-hairline bg-card px-3 py-2">
          <span class="i-lucide-search size-4 text-faint" />
          <input
            v-model="search"
            type="text"
            placeholder="Search ticker or name..."
            class="w-full bg-transparent text-sm text-ink outline-none placeholder:text-faint"
          >
        </div>

        <div>
          <p class="ef-label mb-2">
            Sectors
          </p>
          <button
            v-for="s in sectors"
            :key="s.key"
            type="button"
            class="flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-sm transition-colors"
            :class="facet.kind === 'sector' && facet.value === s.key ? 'bg-sage-soft text-sage-deep' : 'text-soft hover:bg-card-2'"
            @click="facet = { kind: 'sector', value: s.key }"
          >
            <span
              class="size-2.5 rounded-full"
              :style="{ backgroundColor: s.color }"
            />
            {{ s.name }}
          </button>
        </div>

        <div>
          <p class="ef-label mb-2">
            Exchanges
          </p>
          <button
            v-for="ex in EXCHANGES"
            :key="ex"
            type="button"
            class="flex w-full items-center justify-between rounded-lg px-2 py-1.5 text-sm transition-colors"
            :class="facet.kind === 'exchange' && facet.value === ex ? 'bg-sage-soft text-sage-deep' : 'text-soft hover:bg-card-2'"
            @click="facet = { kind: 'exchange', value: ex }"
          >
            {{ ex }}
          </button>
        </div>

        <div>
          <p class="ef-label mb-2">
            Hall of Fame
          </p>
          <button
            v-for="g in filteredGurus"
            :key="g.slug"
            type="button"
            class="flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-left text-sm transition-colors"
            :class="facet.kind === 'guru' && facet.value === g.slug ? 'bg-sage-soft text-sage-deep' : 'text-soft hover:bg-card-2'"
            @click="facet = { kind: 'guru', value: g.slug }"
          >
            <span class="i-lucide-trophy size-3.5 shrink-0 text-gold" />
            <span class="min-w-0">
              <span class="block truncate">{{ g.name }}</span>
              <span class="block truncate text-[11px] text-faint">{{ g.firm }}</span>
            </span>
          </button>
          <p
            v-if="!filteredGurus.length"
            class="px-2 py-1 text-xs text-faint"
          >
            No match.
          </p>
        </div>
      </aside>

      <!-- Center: results -->
      <div>
        <div class="mb-3 flex items-center justify-between">
          <h2 class="font-display text-lg font-bold text-ink">
            {{ facetLabel }}
            <span class="ml-1 text-sm font-normal text-faint">{{ items.length }} players</span>
          </h2>
          <span
            v-if="facet.kind === 'guru'"
            class="ef-label"
          >from 13F, delayed</span>
        </div>

        <div
          v-if="!items.length"
          class="rounded-2xl border border-dashed border-hairline py-16 text-center text-sm text-soft"
        >
          Nothing here. Try another sector, exchange, or guru.
        </div>

        <div
          v-else
          class="grid grid-cols-1 gap-3 md:grid-cols-2"
        >
          <div
            v-for="it in items"
            :key="it.ticker"
            class="rounded-2xl border bg-card p-4 transition-all hover:shadow-md"
            :class="selectedTicker === it.ticker ? 'border-sage ring-1 ring-sage' : it.onTeam ? 'border-sage/40' : 'border-hairline'"
          >
            <button
              type="button"
              class="block w-full text-left"
              @click="pick(it.ticker)"
            >
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="flex items-center gap-2">
                    <span class="ef-num font-bold text-ink">{{ it.ticker }}</span>
                    <RoleBadge :player="it.player" />
                  </div>
                  <p class="truncate text-xs text-faint">
                    {{ it.name }}
                  </p>
                </div>
                <span
                  class="ef-num shrink-0 rounded-md px-2 py-0.5 text-xs font-medium"
                  :class="mvpTierClasses(it.player.mvp_score)"
                >{{ Math.round(it.player.mvp_score) }}</span>
              </div>

              <div class="mt-2 flex items-center gap-3 text-xs text-faint">
                <span class="flex items-center gap-1">
                  <span
                    class="size-2 rounded-full"
                    :style="{ backgroundColor: it.meta.color }"
                  />
                  {{ it.meta.name }}
                </span>
                <span>{{ it.exchange }}</span>
              </div>

              <div class="mt-2 flex items-baseline gap-2">
                <span class="ef-num font-semibold text-ink">{{ money(it.price, 2) }}</span>
                <span
                  class="ef-num text-xs"
                  :class="it.change >= 0 ? 'text-gain' : 'text-loss'"
                >{{ it.change >= 0 ? '+' : '' }}{{ pct1(it.change) }}</span>
                <span class="ml-auto text-xs text-soft">Off {{ Math.round(it.player.offensive_contribution * 100) }} · Def {{ Math.round(it.player.defensive_contribution * 100) }}</span>
              </div>
            </button>

            <button
              type="button"
              class="mt-3 w-full rounded-lg py-2 text-sm font-medium transition-colors"
              :class="it.onTeam ? 'border border-hairline bg-card text-ink hover:bg-card-2' : 'bg-sage text-white hover:bg-sage-deep'"
              @click="addToTeam(it.ticker, it.name)"
            >
              {{ it.onTeam ? 'On team ✓ Remove' : 'Add to team' }}
            </button>
          </div>
        </div>
      </div>

      <!-- Right: stats detail + team -->
      <aside class="space-y-5">
        <EfCard
          v-if="selected"
          padded
        >
          <p class="ef-label mb-3">
            Player stats
          </p>
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span class="ef-num text-3xl font-bold text-ink">{{ selected.ticker }}</span>
                <RoleBadge
                  :player="selected.player"
                  with-label
                />
              </div>
              <p class="mt-1 truncate text-sm text-soft">
                {{ selected.name }}
              </p>
              <p class="mt-0.5 text-xs text-faint">
                {{ selected.meta.name }} · {{ selected.exchange }}
              </p>
            </div>
            <div class="shrink-0 text-center">
              <div
                class="flex size-16 flex-col items-center justify-center rounded-2xl"
                :class="mvpTierClasses(selected.player.mvp_score)"
              >
                <span class="font-display text-2xl font-bold leading-none">{{ Math.round(selected.player.mvp_score) }}</span>
              </div>
              <p class="ef-label mt-1">
                MVP
              </p>
            </div>
          </div>

          <!-- Price + sparkline -->
          <div class="mt-4 flex items-end justify-between gap-3">
            <div>
              <span class="ef-num text-2xl font-bold text-ink">{{ money(selected.price, 2) }}</span>
              <span
                class="ef-num ml-1 text-sm font-medium"
                :class="selected.change >= 0 ? 'text-gain' : 'text-loss'"
              >{{ selected.change >= 0 ? '+' : '' }}{{ pct1(selected.change) }}</span>
            </div>
            <div class="w-28">
              <Sparkline
                :values="sparkFor(selected.ticker, selected.player.cagr)"
                :up="selected.change >= 0"
              />
            </div>
          </div>

          <div class="mt-4 flex gap-2.5 rounded-xl bg-sage-soft/60 p-3.5">
            <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-sage text-sm font-bold text-white">D</span>
            <p class="text-sm leading-relaxed text-soft">
              {{ scoutingLine(useAssetRole().roleKey(selected.player), selected.ticker) }}
            </p>
          </div>

          <div class="mt-4 grid grid-cols-2 gap-3">
            <div class="rounded-xl bg-card-2 p-3">
              <p class="ef-label">
                Offensive
              </p>
              <p class="ef-num mt-0.5 text-lg font-bold text-ink">
                {{ pct(selected.player.offensive_contribution) }}
              </p>
            </div>
            <div class="rounded-xl bg-card-2 p-3">
              <p class="ef-label">
                Defensive
              </p>
              <p class="ef-num mt-0.5 text-lg font-bold text-ink">
                {{ pct(selected.player.defensive_contribution) }}
              </p>
            </div>
            <div class="rounded-xl bg-card-2 p-3">
              <p class="ef-label">
                Typical year
              </p>
              <p class="ef-num mt-0.5 text-lg font-bold text-ink">
                {{ pct1(selected.player.cagr) }}
              </p>
            </div>
            <div class="rounded-xl bg-card-2 p-3">
              <p class="ef-label">
                How far it falls
              </p>
              <p class="ef-num mt-0.5 text-lg font-bold text-ink">
                {{ pct1(selected.player.max_drawdown) }}
              </p>
            </div>
            <div class="rounded-xl bg-card-2 p-3">
              <p class="ef-label">
                Sharpe
              </p>
              <p class="ef-num mt-0.5 text-lg font-bold text-ink">
                {{ dec2(selected.player.sharpe_ratio) }}
              </p>
            </div>
            <div class="rounded-xl bg-card-2 p-3">
              <p class="ef-label">
                Coverage
              </p>
              <p class="ef-num mt-0.5 text-lg font-bold text-ink">
                {{ pct(selected.player.confidence) }}
              </p>
            </div>
          </div>

          <button
            type="button"
            class="mt-4 w-full rounded-xl py-3 text-[15px] font-medium transition-colors"
            :class="selected.onTeam ? 'border border-hairline bg-card text-ink hover:bg-card-2' : 'bg-sage text-white hover:bg-sage-deep'"
            @click="addToTeam(selected.ticker, selected.name)"
          >
            {{ selected.onTeam ? 'Remove from team' : 'Add to team' }}
          </button>
        </EfCard>

        <EfCard padded>
          <div class="flex items-center justify-between">
            <h3 class="font-display text-base font-bold text-ink">
              Your team
            </h3>
            <span class="ef-label">{{ roster.includedPlayers.length }} on team</span>
          </div>
          <div
            v-if="!roster.includedPlayers.length"
            class="py-4 text-center text-xs text-soft"
          >
            No one yet. Add players from the board.
          </div>
          <ul
            v-else
            class="mt-2 space-y-1.5"
          >
            <li
              v-for="p in roster.includedPlayers"
              :key="p.ticker"
              class="flex items-center justify-between gap-2"
            >
              <span class="flex items-center gap-2">
                <RoleBadge :player="p" />
                <span class="ef-num text-sm font-semibold text-ink">{{ p.ticker }}</span>
              </span>
              <span
                class="ef-num rounded px-1.5 py-0.5 text-[11px] font-medium"
                :class="mvpTierClasses(p.mvp_score)"
              >{{ Math.round(p.mvp_score) }}</span>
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
      </aside>
    </div>
  </div>
</template>
