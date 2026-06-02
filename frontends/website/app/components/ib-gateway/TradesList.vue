<script setup lang="ts">
interface Trade {
  ticker_symbol: string
  action: string
  quantity: number
  current_quantity: number
  target_quantity: number
  latest_price: number
  scaled_allocation: number
}

const props = defineProps<{
  trades: Trade[]
  loading?: boolean
  editable?: boolean
}>()

const emit = defineEmits<{
  'update-quantity': [index: number, quantity: number]
  'update-allocation': [index: number, allocation: number]
}>()

const columns: TableColumn<Trade>[] = [
  {
    accessorKey: 'ticker_symbol',
    header: 'Symbol',
    cell: ({ row }) => h('span', { class: 'font-semibold text-gray-900' }, row.getValue('ticker_symbol')),
  },
  {
    accessorKey: 'action',
    header: 'Action',
    cell: ({ row }) => {
      const action = row.getValue('action')
      return h('span', {
        class: `font-semibold px-2 py-1 rounded text-xs ${getActionColor(action)}`,
      }, action)
    },
  },
  {
    accessorKey: 'quantity',
    header: 'Quantity',
    cell: ({ row }) => {
      if (props.editable) {
        return h('input', {
          type: 'number',
          value: row.getValue('quantity'),
          min: 0,
          step: 1,
          class: 'w-20 px-2 py-1 text-sm font-medium bg-default border border-default rounded focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent text-highlighted',
          onInput: (e: Event) => {
            const value = Math.max(0, Math.floor(Number((e.target as HTMLInputElement).value) || 0))
            emit('update-quantity', row.index, value)
          },
        })
      }
      return h('span', { class: 'font-medium' }, formatNumber(row.getValue('quantity')))
    },
  },
  {
    accessorKey: 'current_quantity',
    header: 'Current Qty',
    cell: ({ row }) => h('span', { class: 'text-gray-700' }, formatNumber(row.getValue('current_quantity'))),
  },
  {
    accessorKey: 'target_quantity',
    header: 'Target Qty',
    cell: ({ row }) => h('span', { class: 'text-gray-700' }, formatNumber(row.getValue('target_quantity'))),
  },
  {
    accessorKey: 'latest_price',
    header: 'Latest Price',
    cell: ({ row }) => h('span', {}, formatCurrency(row.getValue('latest_price'))),
  },
  {
    accessorKey: 'scaled_allocation',
    header: 'Allocation %',
    cell: ({ row }) => {
      const value = row.getValue('scaled_allocation') as number
      if (props.editable) {
        return h('div', { class: 'flex items-center gap-1' }, [
          h('input', {
            type: 'number',
            value: (value * 100).toFixed(4),
            min: 0,
            max: 100,
            step: 0.0001,
            class: 'w-24 px-2 py-1 text-sm font-medium bg-default border border-default rounded focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent text-highlighted',
            onInput: (e: Event) => {
              const pct = Math.max(0, Math.min(100, Number((e.target as HTMLInputElement).value) || 0))
              emit('update-allocation', row.index, pct / 100)
            },
          }),
          h('span', { class: 'text-gray-500 text-sm' }, '%'),
        ])
      }
      const percentage = (value * 100).toFixed(4)
      return h('span', { class: 'text-gray-700' }, `${percentage}%`)
    },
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
    maximumFractionDigits: 2,
  }).format(value)
}

const getActionColor = (action: string) => {
  if (action === 'BUY') return 'bg-green-100 text-green-800'
  if (action === 'SELL') return 'bg-red-100 text-red-800'
  return 'bg-gray-100 text-gray-800'
}

// Force UTable to remount when any trade's quantity or allocation changes so
// TanStack Table doesn't serve stale cell values from its internal row cache.
const tableKey = computed(() =>
  props.trades.map(t => `${t.ticker_symbol}:${t.quantity}:${t.scaled_allocation}:${t.action}`).join('|'),
)
</script>

<template>
  <div class="trades-list">
    <div
      v-if="loading"
      class="flex justify-center py-20"
    >
      <UIcon
        name="i-lucide-loader-circle"
        class="size-12 text-blue-500 animate-spin"
      />
    </div>

    <div
      v-else-if="!trades || trades.length === 0"
      class="bg-gray-50 border border-gray-200 rounded-lg p-8 text-center"
    >
      <UIcon
        name="i-lucide-trending-up"
        class="size-12 text-gray-400 mx-auto mb-3"
      />
      <p class="text-gray-600 font-medium">
        No trades available
      </p>
      <p class="text-sm text-gray-500 mt-1">
        Click "Generate Trades" to generate trades based on your allocations
      </p>
    </div>

    <div
      v-else
      class="overflow-x-auto"
    >
      <UTable
        :key="tableKey"
        :data="trades"
        :columns="columns"
      />
    </div>
  </div>
</template>
