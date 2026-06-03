<script setup lang="ts">
// The advanced player analytics table. All metrics, sortable, with multi-select
// for bulk bench/add. Columns mirror the engine's Darwin5PlayerAnalyticsTable.
// This is an opt-in power-user view; consumers default to the court.
const roster = useRosterStore()

type SortKey
  = | 'ticker' | 'cluster' | 'cagr' | 'vol' | 'sharpe' | 'maxdd'
    | 'mar' | 'offensive' | 'defensive' | 'mvp' | 'coverage'

const sortKey = ref<SortKey>('mvp')
const sortDir = ref<'asc' | 'desc'>('desc')
const selected = ref<Set<string>>(new Set())

const columns: Array<{ key: SortKey, label: string, align?: string }> = [
  { key: 'ticker', label: 'Player' },
  { key: 'cluster', label: 'Cluster' },
  { key: 'offensive', label: 'Off', align: 'text-right' },
  { key: 'defensive', label: 'Def', align: 'text-right' },
  { key: 'mvp', label: 'MVP', align: 'text-right' },
  { key: 'maxdd', label: 'Max drop', align: 'text-right' },
  { key: 'cagr', label: 'CAGR', align: 'text-right' },
  { key: 'vol', label: 'Volatility', align: 'text-right' },
  { key: 'sharpe', label: 'Sharpe', align: 'text-right' },
  { key: 'mar', label: 'MAR', align: 'text-right' },
  { key: 'coverage', label: 'Coverage', align: 'text-right' },
]

const valueFor = (p: Player, key: SortKey): number | string => {
  switch (key) {
    case 'ticker': return p.ticker
    case 'cluster': return clusterMeta(p.cluster_label).name
    case 'cagr': return p.cagr
    case 'vol': return p.annualized_volatility
    case 'sharpe': return p.sharpe_ratio
    case 'maxdd': return p.max_drawdown
    case 'mar': return p.mar_ratio
    case 'offensive': return p.offensive_contribution
    case 'defensive': return p.defensive_contribution
    case 'mvp': return p.mvp_score
    case 'coverage': return p.confidence
  }
}

const sorted = computed(() => {
  const rows = [...roster.players]
  rows.sort((a, b) => {
    const av = valueFor(a, sortKey.value)
    const bv = valueFor(b, sortKey.value)
    let cmp: number
    if (typeof av === 'string' && typeof bv === 'string') cmp = av.localeCompare(bv)
    else cmp = (av as number) - (bv as number)
    return sortDir.value === 'asc' ? cmp : -cmp
  })
  return rows
})

const setSort = (key: SortKey) => {
  if (sortKey.value === key) sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
  else {
    sortKey.value = key
    sortDir.value = key === 'ticker' || key === 'cluster' ? 'asc' : 'desc'
  }
}

const allSelected = computed(() => roster.players.length > 0 && selected.value.size === roster.players.length)
const toggleAll = () => {
  if (allSelected.value) selected.value = new Set()
  else selected.value = new Set(roster.players.map(p => p.ticker))
}
const toggleRow = (ticker: string) => {
  const next = new Set(selected.value)
  if (next.has(ticker)) next.delete(ticker)
  else next.add(ticker)
  selected.value = next
}

const benchSelected = () => {
  for (const t of selected.value) if (!roster.isExcluded(t)) roster.toggleExcluded(t)
  selected.value = new Set()
}
const addSelected = () => {
  for (const t of selected.value) if (roster.isExcluded(t)) roster.toggleExcluded(t)
  selected.value = new Set()
}
</script>

<template>
  <EfCard padded>
    <div class="mb-3 flex items-center justify-between gap-3">
      <h2 class="font-display text-lg font-bold text-ink">
        All the numbers
      </h2>
      <div
        v-if="selected.size"
        class="flex items-center gap-2"
      >
        <span class="text-xs text-faint">{{ selected.size }} selected</span>
        <button
          type="button"
          class="rounded-lg border border-hairline px-3 py-1.5 text-sm text-ink hover:bg-card-2"
          @click="benchSelected"
        >
          Bench
        </button>
        <button
          type="button"
          class="rounded-lg bg-sage px-3 py-1.5 text-sm text-white hover:bg-sage-deep"
          @click="addSelected"
        >
          Add to team
        </button>
      </div>
    </div>

    <div
      v-if="!roster.hasPlayers"
      class="py-10 text-center text-sm text-soft"
    >
      Draft some players to see the full table.
    </div>

    <div
      v-else
      class="overflow-x-auto"
    >
      <table class="w-full border-collapse text-sm">
        <thead>
          <tr class="border-b border-hairline text-faint">
            <th class="p-2 text-left">
              <input
                type="checkbox"
                :checked="allSelected"
                class="accent-sage"
                @change="toggleAll"
              >
            </th>
            <th
              v-for="col in columns"
              :key="col.key"
              class="cursor-pointer p-2 font-medium select-none"
              :class="col.align || 'text-left'"
              @click="setSort(col.key)"
            >
              <span class="inline-flex items-center gap-1">
                {{ col.label }}
                <span
                  v-if="sortKey === col.key"
                  class="size-3"
                  :class="sortDir === 'asc' ? 'i-lucide-arrow-up' : 'i-lucide-arrow-down'"
                />
              </span>
            </th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="p in sorted"
            :key="p.ticker"
            class="border-b border-hairline/60 transition-colors hover:bg-card-2"
            :class="{ 'opacity-45': p.isExcluded }"
          >
            <td class="p-2">
              <input
                type="checkbox"
                :checked="selected.has(p.ticker)"
                class="accent-sage"
                @change="toggleRow(p.ticker)"
              >
            </td>
            <td class="p-2">
              <button
                type="button"
                class="flex items-center gap-1.5 text-ink"
                :class="{ 'line-through': p.isExcluded }"
                @click="roster.select(p.ticker)"
              >
                <span class="ef-num font-semibold">{{ p.ticker }}</span>
                <RoleBadge :player="p" />
                <span
                  v-if="p.partial_history"
                  class="text-gold"
                  title="Thinner price history"
                >◑</span>
              </button>
            </td>
            <td class="p-2">
              <span class="inline-flex items-center gap-1.5 text-soft">
                <span
                  class="size-2 rounded-full"
                  :style="{ backgroundColor: clusterColor(p.cluster_label) }"
                />
                {{ clusterMeta(p.cluster_label).name }}
              </span>
            </td>
            <td class="p-2 text-right text-soft">
              {{ Math.round(p.offensive_contribution * 100) }}
            </td>
            <td class="p-2 text-right text-soft">
              {{ Math.round(p.defensive_contribution * 100) }}
            </td>
            <td class="p-2 text-right">
              <span
                class="rounded-md px-2 py-0.5 text-xs font-medium"
                :class="mvpTierClasses(p.mvp_score)"
              >{{ Math.round(p.mvp_score) }}</span>
            </td>
            <td class="p-2 text-right text-soft">
              {{ pct1(p.max_drawdown) }}
            </td>
            <td class="p-2 text-right text-soft">
              {{ pct1(p.cagr) }}
            </td>
            <td class="p-2 text-right text-soft">
              {{ pct1(p.annualized_volatility) }}
            </td>
            <td class="p-2 text-right text-soft">
              {{ dec2(p.sharpe_ratio) }}
            </td>
            <td class="p-2 text-right text-soft">
              {{ dec2(p.mar_ratio) }}
            </td>
            <td
              class="p-2 text-right"
              :class="p.confidence < 1 ? 'text-gold' : 'text-soft'"
            >
              {{ pct1(p.confidence) }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </EfCard>
</template>
