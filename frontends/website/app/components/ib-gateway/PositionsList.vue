<script setup lang="ts">
interface Position {
  id: string
  symbol: string
  position: number
  marketPrice: number
  marketValue: number
  averageCost: number
  unrealizedPNL: number
  realizedPNL: number
  account: string
}

interface SymbolAllocationItem {
  entity_type: string
  entity_id: number
  entity_name: string
  name: string
  symbol: string
  allocation: number
}

interface StrategyAllocation {
  id: number
  player_id: number
  player_type: string
  name: string
  targetAllocation: number
  allocations: SymbolAllocationItem[]
}

const props = defineProps<{
  positions: Position[]
  loading?: boolean
  netLiquidation?: number
  allocations?: StrategyAllocation[]
}>()

// Calculate current allocation % for a position: (qty × price / net_liquidation) × 100
// Falls back to averageCost when marketPrice is unavailable (IB Gateway doesn't return market_price with positions)
const getCurrentAllocation = (position: Position): number | null => {
  if (!props.netLiquidation || props.netLiquidation === 0) {
    return null
  }
  const price = position.marketPrice || position.averageCost
  if (!price) return null
  return (position.position * price) / props.netLiquidation * 100
}

// Calculate target allocation % by summing scaled allocations across all strategies
const getTargetAllocation = (position: Position): number | null => {
  if (!props.allocations || props.allocations.length === 0) {
    return null
  }

  let totalScaledAllocation = 0

  for (const allocation of props.allocations) {
    if (!allocation.allocations || allocation.allocations.length === 0) continue

    const item = allocation.allocations.find(a => a.symbol === position.symbol)
    if (item) {
      const suggestedAllocation = Number(item.allocation) * 100
      const scaledAllocation = (allocation.targetAllocation / 100) * suggestedAllocation
      totalScaledAllocation += scaledAllocation
    }
  }

  if (totalScaledAllocation === 0) {
    return null
  }

  return Number(totalScaledAllocation.toFixed(2))
}

const formatPercent = (value: number) => `${value.toFixed(2)}%`

const columns: TableColumn<Position>[] = [
  {
    accessorKey: 'symbol',
    header: 'Symbol',
    cell: ({ row }) => h('span', { class: 'font-semibold text-highlighted' }, row.getValue('symbol')),
  },
  {
    accessorKey: 'position',
    header: () => h('span', { class: 'flex justify-end' }, 'Current Quantity'),
    cell: ({ row }) => h('span', { class: 'font-medium flex justify-end' }, formatNumber(row.getValue('position'))),
  },
  {
    accessorKey: 'marketPrice',
    header: () => h('span', { class: 'flex justify-end' }, 'Current Price'),
    cell: ({ row }) => {
      const pos = row.original
      const price = pos.marketPrice || pos.averageCost
      return h('span', { class: 'flex justify-end' }, price ? formatCurrency(price) : '—')
    },
  },
  {
    id: 'currentAllocation',
    header: () => h('span', { class: 'flex justify-end' }, 'Current Allocation'),
    cell: ({ row }) => {
      const pct = getCurrentAllocation(row.original)
      if (pct !== null) {
        return h('span', { class: 'font-medium flex justify-end' }, formatPercent(pct))
      }
      return h('span', { class: 'flex justify-end text-dimmed' }, '—')
    },
  },
  {
    id: 'targetAllocation',
    header: () => h('span', { class: 'flex justify-end' }, 'Target Allocation'),
    cell: ({ row }) => {
      const pct = getTargetAllocation(row.original)
      if (pct !== null) {
        return h('span', { class: 'font-medium flex justify-end text-primary' }, formatPercent(pct))
      }
      return h('span', { class: 'flex justify-end text-dimmed' }, '—')
    },
  },
  {
    accessorKey: 'averageCost',
    header: () => h('span', { class: 'flex justify-end' }, 'Avg Cost'),
    cell: ({ row }) => h('span', { class: 'flex justify-end' }, formatCurrency(row.getValue('averageCost'))),
  },
]

const formatCurrency = (value: number) => {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(value)
}

const formatNumber = (value: number) => {
  return new Intl.NumberFormat('en-US', {
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(value)
}
</script>

<template>
  <div class="positions-list">
    <div
      v-if="loading"
      class="flex justify-center py-20"
    >
      <UIcon
        name="i-lucide-loader-circle"
        class="size-12 text-primary animate-spin"
      />
    </div>

    <div
      v-else-if="!positions || positions.length === 0"
      class="bg-default border border-default rounded-lg p-8 text-center"
    >
      <UIcon
        name="i-lucide-inbox"
        class="size-12 text-dimmed mx-auto mb-3"
      />
      <p class="text-default font-medium">
        No positions available
      </p>
      <p class="text-sm text-muted mt-1">
        Positions will appear here when received from IB Gateway
      </p>
    </div>

    <div
      v-else
      class="overflow-x-auto"
    >
      <UTable
        :data="positions"
        :columns="columns"
      />
    </div>
  </div>
</template>
