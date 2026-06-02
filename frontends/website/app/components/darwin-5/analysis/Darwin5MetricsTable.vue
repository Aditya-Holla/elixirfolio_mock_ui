<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'

const props = defineProps({
  metrics: {
    type: Object,
    required: true,
  },
})

const { isLessThenMedium } = useScreenBreakPoints()

const portfolios = new Set([
  'aggressive',
  'conservative',
  'moderate',
  'growth',
  'very-aggressive',
])

interface MetricRow {
  _key: string
  _isPortfolio: boolean
  name: string
  cagr: string
  volatility: string
  max_dd: string
  sharpe: number | undefined
  mar: number | undefined
  recovery_months: number | undefined
}

const rows = computed<MetricRow[]>(() =>
  Object.entries(props.metrics).map(([key, indicator]: [string, Record<string, number>]) => ({
    _key: key,
    _isPortfolio: portfolios.has(key),
    name: key.replace(/[_-]/g, ' '),
    cagr: `${(Number(indicator.cagr) * 100).toFixed(2)}%`,
    volatility: `${(Number(indicator.standard_deviation) * 100).toFixed(2)}%`,
    max_dd: `${(Number(indicator.max_draw_down) * 100).toFixed(2)}%`,
    sharpe: indicator.sharpe_ratio,
    mar: indicator.mar_ratio,
    recovery_months: indicator.recovery_months,
  })),
)

const numericHeader = (label: string) => () => h('div', { class: 'text-right' }, label)

const numericCell = (key: keyof MetricRow) => ({ row }: { row: { getValue: (k: string) => unknown, original: MetricRow } }) =>
  h('div', { class: ['text-right', row.original._isPortfolio ? 'font-bold' : ''] }, row.getValue(key))

const columns = computed<TableColumn<MetricRow>[]>(() => [
  {
    accessorKey: 'name',
    header: 'Name',
    cell: ({ row }) => h(
      'span',
      { class: ['capitalize', row.original._isPortfolio ? 'font-bold' : ''] },
      row.getValue('name'),
    ),
  },
  { accessorKey: 'cagr', header: numericHeader('CAGR'), cell: numericCell('cagr') },
  { accessorKey: 'volatility', header: numericHeader('Volatility'), cell: numericCell('volatility') },
  {
    accessorKey: 'max_dd',
    header: numericHeader(isLessThenMedium.value ? 'Max DD' : 'Maximum Draw-Down'),
    cell: numericCell('max_dd'),
  },
  {
    accessorKey: 'sharpe',
    header: numericHeader(isLessThenMedium.value ? 'Sharpe' : 'Sharpe Ratio'),
    cell: numericCell('sharpe'),
  },
  {
    accessorKey: 'mar',
    header: numericHeader(isLessThenMedium.value ? 'MAR' : 'MAR Ratio'),
    cell: numericCell('mar'),
  },
  { accessorKey: 'recovery_months', header: numericHeader('Recovery Months'), cell: numericCell('recovery_months') },
])
</script>

<template>
  <UTable
    :data="rows"
    :columns="columns"
  />
</template>
