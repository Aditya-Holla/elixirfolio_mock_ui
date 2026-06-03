<script setup lang="ts">
// Add draft pick. Players can come from more than a manual ticker box: from the
// gurus' 13F filings, a consensus committee of those gurus, strategy ETFs, or
// curated theme watchlists. Every source ends the same way: tickers drop into
// the roster and Darwin runs player-analysis on them.
const roster = useRosterStore()
const hof = useHallOfFame()
const themes = useThemes()

type SourceKey = 'gurus' | 'committee' | 'etfs' | 'curated' | 'mylists' | 'manual'

const sourceGroups: Array<{ group: string, items: Array<{ key: SourceKey, label: string }> }> = [
  {
    group: 'Sources',
    items: [
      { key: 'gurus', label: 'Gurus' },
      { key: 'committee', label: 'Guru Committee' },
      { key: 'etfs', label: 'ETFs as Gurus' },
    ],
  },
  {
    group: 'Watchlists',
    items: [
      { key: 'curated', label: 'Curated Watchlists' },
      { key: 'mylists', label: 'My Lists' },
      { key: 'manual', label: 'Manual Tickers' },
    ],
  },
]

const SOURCE_LABEL: Record<SourceKey, string> = {
  gurus: 'Gurus', committee: 'Guru Committee', etfs: 'ETFs as Gurus',
  curated: 'Curated Watchlists', mylists: 'My Lists', manual: 'Manual Tickers',
}

const source = ref<SourceKey>('manual')
const menuOpen = ref(false)
const collapsed = ref(false)

const choose = (key: SourceKey) => {
  source.value = key
  menuOpen.value = false
}

// Gurus (13F filings).
const guruSlug = ref(hof.list()[0]!.slug)
const guru = computed(() => hof.get(guruSlug.value)!)

// Guru Committee: names held by two or more gurus (a consensus book).
const committee = computed(() => {
  const counts = new Map<string, { name: string, count: number, weight: number }>()
  for (const inv of hof.list()) {
    for (const h of inv.holdings) {
      const cur = counts.get(h.ticker) ?? { name: h.name, count: 0, weight: 0 }
      cur.count += 1
      cur.weight += h.weight
      counts.set(h.ticker, cur)
    }
  }
  return [...counts.entries()]
    .filter(([, v]) => v.count >= 2)
    .sort((a, b) => b[1].count - a[1].count || b[1].weight - a[1].weight)
    .map(([ticker, v]) => ({ ticker, name: v.name, count: v.count }))
})

// ETFs as gurus: each ETF embodies a strategy you can hire.
const etfGurus = [
  { ticker: 'SPY', name: 'The whole market (S&P 500)' },
  { ticker: 'QQQ', name: 'Big tech (Nasdaq 100)' },
  { ticker: 'SCHD', name: 'Dividend growth' },
  { ticker: 'MTUM', name: 'Momentum factor' },
  { ticker: 'QUAL', name: 'Quality factor' },
  { ticker: 'USMV', name: 'Low volatility' },
  { ticker: 'VIG', name: 'Dividend appreciation' },
]

// Curated watchlists: the themes.
const themeKey = ref(themes.list()[0]!.key)
const theme = computed(() => themes.get(themeKey.value)!)

const isOn = (ticker: string) => roster.tickers.some(t => t.ticker === ticker.toUpperCase())
const addOne = (ticker: string, name: string) => roster.addTicker(ticker, name)
const addAll = (items: Array<{ ticker: string, name: string }>) => roster.addMany(items)
</script>

<template>
  <EfCard padded>
    <button
      type="button"
      class="flex w-full items-center justify-between"
      @click="collapsed = !collapsed"
    >
      <span class="flex items-center gap-2">
        <span class="i-lucide-plus size-4 text-sage" />
        <span class="ef-label">Add draft pick</span>
      </span>
      <span
        class="size-4 text-faint"
        :class="collapsed ? 'i-lucide-chevron-down' : 'i-lucide-chevron-up'"
      />
    </button>

    <div v-show="!collapsed">
      <!-- Source selector -->
      <p class="ef-label mt-4">
        Source type
      </p>
      <div class="mt-1.5 flex items-center gap-2">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-sage text-white">
          <span class="i-lucide-hash size-5" />
        </span>
        <div class="relative flex-1">
          <button
            type="button"
            class="flex w-full items-center justify-between rounded-lg border bg-card px-3.5 py-2.5 text-left text-[15px] text-ink transition-colors"
            :class="menuOpen ? 'border-sage' : 'border-hairline hover:border-sage/50'"
            @click="menuOpen = !menuOpen"
          >
            {{ SOURCE_LABEL[source] }}
            <span
              class="i-lucide-chevron-down size-4 text-faint transition-transform"
              :class="{ 'rotate-180': menuOpen }"
            />
          </button>

          <!-- click-outside backdrop -->
          <div
            v-if="menuOpen"
            class="fixed inset-0 z-40"
            @click="menuOpen = false"
          />

          <div
            v-if="menuOpen"
            class="absolute inset-x-0 top-full z-50 mt-1.5 overflow-hidden rounded-xl border border-hairline bg-card py-1.5 shadow-xl"
          >
            <template
              v-for="grp in sourceGroups"
              :key="grp.group"
            >
              <p class="ef-label px-4 pb-1 pt-2">
                {{ grp.group }}
              </p>
              <button
                v-for="item in grp.items"
                :key="item.key"
                type="button"
                class="flex w-full items-center justify-between px-4 py-2.5 text-left text-[15px] transition-colors"
                :class="source === item.key ? 'bg-sage-soft font-medium text-sage-deep' : 'text-ink hover:bg-card-2'"
                @click="choose(item.key)"
              >
                {{ item.label }}
                <span
                  v-if="source === item.key"
                  class="i-lucide-check size-4 text-sage"
                />
              </button>
            </template>
          </div>
        </div>
      </div>

      <!-- Source content -->
      <div class="mt-4">
        <!-- Manual -->
        <TickerSearch v-if="source === 'manual'" />

        <!-- Gurus (13F) -->
        <div v-else-if="source === 'gurus'">
          <div class="flex items-center justify-between gap-3">
            <select
              v-model="guruSlug"
              class="flex-1 rounded-lg border border-hairline bg-card px-3 py-2 text-[15px] text-ink"
            >
              <option
                v-for="inv in hof.list()"
                :key="inv.slug"
                :value="inv.slug"
              >
                {{ inv.name }} · {{ inv.firm }}
              </option>
            </select>
            <button
              type="button"
              class="shrink-0 rounded-lg bg-sage px-3 py-2 text-sm font-medium text-white hover:bg-sage-deep"
              @click="addAll(guru.holdings.map(h => ({ ticker: h.ticker, name: h.name })))"
            >
              Add lineup
            </button>
          </div>
          <p class="mt-2 text-xs text-faint">
            From the latest 13F filing, delayed up to 45 days. Use it to learn, not to follow.
          </p>
          <ul class="mt-3 max-h-56 space-y-1 overflow-y-auto">
            <li
              v-for="h in guru.holdings"
              :key="h.ticker"
              class="flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 hover:bg-card-2"
            >
              <span class="flex min-w-0 items-center gap-2">
                <span class="ef-num w-14 font-semibold text-ink">{{ h.ticker }}</span>
                <span class="truncate text-sm text-soft">{{ h.name }}</span>
              </span>
              <span class="flex items-center gap-2">
                <span class="ef-num text-xs text-faint">{{ pct1(h.weight) }}</span>
                <button
                  type="button"
                  :disabled="isOn(h.ticker)"
                  class="rounded-md border border-hairline px-2 py-1 text-xs text-ink hover:bg-sage-soft disabled:opacity-40"
                  @click="addOne(h.ticker, h.name)"
                >
                  {{ isOn(h.ticker) ? 'Added' : 'Add' }}
                </button>
              </span>
            </li>
          </ul>
        </div>

        <!-- Guru Committee -->
        <div v-else-if="source === 'committee'">
          <div class="flex items-center justify-between">
            <p class="text-sm text-soft">
              Names two or more gurus hold. A consensus book.
            </p>
            <button
              type="button"
              class="shrink-0 rounded-lg bg-sage px-3 py-2 text-sm font-medium text-white hover:bg-sage-deep"
              @click="addAll(committee.map(c => ({ ticker: c.ticker, name: c.name })))"
            >
              Add committee
            </button>
          </div>
          <ul class="mt-3 max-h-56 space-y-1 overflow-y-auto">
            <li
              v-for="c in committee"
              :key="c.ticker"
              class="flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 hover:bg-card-2"
            >
              <span class="flex min-w-0 items-center gap-2">
                <span class="ef-num w-14 font-semibold text-ink">{{ c.ticker }}</span>
                <span class="truncate text-sm text-soft">{{ c.name }}</span>
              </span>
              <span class="flex items-center gap-2">
                <span class="rounded-full bg-sage-soft px-2 py-0.5 text-[10px] font-medium text-sage-deep">{{ c.count }} gurus</span>
                <button
                  type="button"
                  :disabled="isOn(c.ticker)"
                  class="rounded-md border border-hairline px-2 py-1 text-xs text-ink hover:bg-sage-soft disabled:opacity-40"
                  @click="addOne(c.ticker, c.name)"
                >
                  {{ isOn(c.ticker) ? 'Added' : 'Add' }}
                </button>
              </span>
            </li>
          </ul>
        </div>

        <!-- ETFs as gurus -->
        <div v-else-if="source === 'etfs'">
          <p class="text-sm text-soft">
            Each ETF is a strategy you can hire wholesale.
          </p>
          <ul class="mt-3 space-y-1">
            <li
              v-for="e in etfGurus"
              :key="e.ticker"
              class="flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 hover:bg-card-2"
            >
              <span class="flex min-w-0 items-center gap-2">
                <span class="ef-num w-14 font-semibold text-ink">{{ e.ticker }}</span>
                <span class="truncate text-sm text-soft">{{ e.name }}</span>
              </span>
              <button
                type="button"
                :disabled="isOn(e.ticker)"
                class="rounded-md border border-hairline px-2 py-1 text-xs text-ink hover:bg-sage-soft disabled:opacity-40"
                @click="addOne(e.ticker, e.name)"
              >
                {{ isOn(e.ticker) ? 'Added' : 'Add' }}
              </button>
            </li>
          </ul>
        </div>

        <!-- Curated watchlists -->
        <div v-else-if="source === 'curated'">
          <div class="flex items-center justify-between gap-3">
            <select
              v-model="themeKey"
              class="flex-1 rounded-lg border border-hairline bg-card px-3 py-2 text-[15px] text-ink"
            >
              <option
                v-for="t in themes.list()"
                :key="t.key"
                :value="t.key"
              >
                {{ t.name }}
              </option>
            </select>
            <button
              type="button"
              class="shrink-0 rounded-lg bg-sage px-3 py-2 text-sm font-medium text-white hover:bg-sage-deep"
              @click="addAll(theme.assets)"
            >
              Add list
            </button>
          </div>
          <p class="mt-2 text-xs text-faint">
            {{ theme.blurb }}
          </p>
          <ul class="mt-3 space-y-1">
            <li
              v-for="a in theme.assets"
              :key="a.ticker"
              class="flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 hover:bg-card-2"
            >
              <span class="flex min-w-0 items-center gap-2">
                <span class="ef-num w-14 font-semibold text-ink">{{ a.ticker }}</span>
                <span class="truncate text-sm text-soft">{{ a.name }}</span>
              </span>
              <button
                type="button"
                :disabled="isOn(a.ticker)"
                class="rounded-md border border-hairline px-2 py-1 text-xs text-ink hover:bg-sage-soft disabled:opacity-40"
                @click="addOne(a.ticker, a.name)"
              >
                {{ isOn(a.ticker) ? 'Added' : 'Add' }}
              </button>
            </li>
          </ul>
        </div>

        <!-- My Lists (stub) -->
        <div
          v-else
          class="rounded-xl border border-dashed border-hairline py-8 text-center"
        >
          <span class="i-lucide-list-plus mx-auto size-6 text-faint" />
          <p class="mt-2 text-sm text-soft">
            You have no saved lists yet.
          </p>
          <p class="mt-0.5 text-xs text-faint">
            Save a roster as a list to draft from it later.
          </p>
        </div>
      </div>
    </div>
  </EfCard>
</template>
