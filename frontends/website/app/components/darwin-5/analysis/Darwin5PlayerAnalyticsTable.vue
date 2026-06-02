<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'
import { UButton, UCheckbox } from '#components'

const props = defineProps({
  players: {
    type: Array as () => Record<string, any>[],
    required: true,
  },
  excludedPlayers: {
    type: Array as () => string[],
    default: () => [],
  },
})

const emit = defineEmits<{
  excludePlayers: [tickers: string[]]
  includePlayers: [tickers: string[]]
}>()

interface PlayerRow {
  ticker: string
  cluster_label: string
  cagr: number
  annualized_volatility: number
  sharpe_ratio: number
  max_drawdown: number
  mar_ratio: number
  offensive_contribution: number
  defensive_contribution: number
  mvp_score: number
  confidence: number
  partial_history: boolean
  isExcluded: boolean
  selected: boolean
}

const selectedSet = ref(new Set<string>())
watch(() => props.players, () => {
  selectedSet.value = new Set()
})

const rows = computed<PlayerRow[]>(() => {
  const excludedSet = new Set((props.excludedPlayers || []).map(String))
  return [...(props.players || [])]
    .sort((a, b) => (b.mvp_score ?? 0) - (a.mvp_score ?? 0))
    .map(p => ({
      ticker: String(p.ticker),
      cluster_label: String(p.cluster_label ?? ''),
      cagr: p.cagr ?? 0,
      annualized_volatility: p.annualized_volatility ?? 0,
      sharpe_ratio: p.sharpe_ratio ?? 0,
      max_drawdown: p.max_drawdown ?? 0,
      mar_ratio: p.mar_ratio ?? 0,
      offensive_contribution: Math.round((p.offensive_contribution ?? 0) * 100),
      defensive_contribution: Math.round((p.defensive_contribution ?? 0) * 100),
      mvp_score: p.mvp_score ?? 0,
      confidence: p.confidence ?? 1,
      partial_history: Boolean(p.partial_history),
      isExcluded: excludedSet.has(String(p.ticker)),
      selected: selectedSet.value.has(String(p.ticker)),
    }))
})

const hasPartial = computed(() => rows.value.some(r => r.partial_history))
const selectedTickers = computed(() => [...selectedSet.value])
const allSelected = computed(() => rows.value.length > 0 && selectedSet.value.size === rows.value.length)

const toggleAll = (checked: boolean) => {
  selectedSet.value = checked ? new Set(rows.value.map(r => r.ticker)) : new Set()
}

const sortIcon = (isSorted: false | 'asc' | 'desc') =>
  isSorted === 'asc'
    ? 'i-lucide-arrow-up-narrow-wide'
    : isSorted === 'desc'
      ? 'i-lucide-arrow-down-wide-narrow'
      : 'i-lucide-arrow-up-down'

const sh = ({ column }: { column: any }, label: string) =>
  h('div', { class: 'flex items-center gap-1 text-nowrap' }, [
    h(UButton, {
      color: 'neutral',
      variant: 'ghost',
      size: 'xs',
      icon: sortIcon(column.getIsSorted()),
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
    }),
    label,
  ])

const rsh = ({ column }: { column: any }, label: string) =>
  h('div', { class: 'flex items-center justify-end gap-1 text-nowrap' }, [
    label,
    h(UButton, {
      color: 'neutral',
      variant: 'ghost',
      size: 'xs',
      icon: sortIcon(column.getIsSorted()),
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
    }),
  ])

const rc = (fn: (r: PlayerRow) => string) => ({ row }: { row: { original: PlayerRow } }) =>
  h('div', { class: 'text-right tabular-nums' }, fn(row.original))

const pct1 = (v: number) => `${(v * 100).toFixed(1)}%`
const dec2 = (v: number) => v.toFixed(2)

const columns = computed<TableColumn<PlayerRow>[]>(() => [
  {
    id: 'select',
    header: () => h(UCheckbox, {
      'modelValue': allSelected.value,
      'onUpdate:modelValue': toggleAll,
    }),
    cell: ({ row }) => h(UCheckbox, {
      'modelValue': row.original.selected,
      'onUpdate:modelValue': (v: boolean) => {
        const next = new Set(selectedSet.value)
        if (v) next.add(row.original.ticker)
        else next.delete(row.original.ticker)
        selectedSet.value = next
      },
    }),
  },
  {
    accessorKey: 'ticker',
    header: headerData => sh(headerData, 'Ticker'),
    cell: ({ row }) => {
      const p = row.original
      return h('div', { class: ['flex items-center gap-1', p.isExcluded ? 'opacity-50' : ''] }, [
        h('span', { class: ['', p.isExcluded ? 'line-through text-gray-400' : ''] }, p.ticker),
        ...(p.partial_history ? [h('span', { class: 'text-amber-500 text-xs' }, '◑')] : []),
        ...(p.isExcluded ? [h('span', { class: 'text-xs text-amber-500' }, '(excluded)')] : []),
      ])
    },
  },
  {
    accessorKey: 'cluster_label',
    header: headerData => sh(headerData, 'Cluster'),
    cell: ({ row }) =>
      h(
        'span',
        { class: 'inline-block rounded-full px-2 py-0.5 text-xs bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300' },
        row.original.cluster_label,
      ),
  },
  { accessorKey: 'cagr', header: headerData => rsh(headerData, 'CAGR'), cell: rc(r => pct1(r.cagr)) },
  { accessorKey: 'annualized_volatility', header: headerData => rsh(headerData, 'Ann. Vol'), cell: rc(r => pct1(r.annualized_volatility)) },
  { accessorKey: 'sharpe_ratio', header: headerData => rsh(headerData, 'Sharpe'), cell: rc(r => dec2(r.sharpe_ratio)) },
  { accessorKey: 'max_drawdown', header: headerData => rsh(headerData, 'Max DD'), cell: rc(r => pct1(r.max_drawdown)) },
  { accessorKey: 'mar_ratio', header: headerData => rsh(headerData, 'MAR'), cell: rc(r => dec2(r.mar_ratio)) },
  { accessorKey: 'offensive_contribution', header: headerData => rsh(headerData, 'Offensive'), cell: rc(r => String(r.offensive_contribution)) },
  { accessorKey: 'defensive_contribution', header: headerData => rsh(headerData, 'Defensive'), cell: rc(r => String(r.defensive_contribution)) },
  {
    accessorKey: 'mvp_score',
    header: headerData => rsh(headerData, 'MVP'),
    cell: ({ row }) =>
      h('div', { class: 'text-right font-bold tabular-nums' }, String(Math.round(row.original.mvp_score))),
  },
  {
    accessorKey: 'confidence',
    header: headerData => rsh(headerData, 'Coverage'),
    cell: ({ row }) => {
      const pct = row.original.confidence
      return h('div', { class: ['text-right tabular-nums', pct < 1 ? 'text-amber-500' : ''] }, pct1(pct))
    },
  },
])
</script>

<template>
  <div>
    <div
      v-if="selectedTickers.length > 0"
      class="mb-2 flex items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2"
    >
      <span class="text-xs text-gray-500">{{ selectedTickers.length }} selected</span>
      <UButton
        size="xs"
        variant="soft"
        color="warning"
        icon="i-lucide-ban"
        label="Exclude"
        @click="emit('excludePlayers', selectedTickers)"
      />
      <UButton
        size="xs"
        variant="soft"
        color="success"
        icon="i-lucide-check-circle-2"
        label="Include"
        @click="emit('includePlayers', selectedTickers)"
      />
      <UButton
        size="xs"
        variant="ghost"
        color="neutral"
        icon="i-lucide-x"
        label="Clear"
        @click="selectedSet = new Set()"
      />
    </div>

    <div class="overflow-x-auto">
      <UTable
        :data="rows"
        :columns="columns"
      />
      <p
        v-if="hasPartial"
        class="mt-2 px-1 text-xs text-gray-400"
      >
        ◑ Partial history
      </p>
    </div>
  </div>
</template>
