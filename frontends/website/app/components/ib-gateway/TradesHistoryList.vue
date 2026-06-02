<script setup lang="ts">
interface Trade {
  id: string
  symbol: string
  exchange: string
  action: string
  quantity: number
  status: string
}

defineProps<{
  trades: Trade[]
  loading?: boolean
}>()

const columns: TableColumn<Trade>[] = [
  {
    accessorKey: 'symbol',
    header: 'Symbol',
    cell: ({ row }) => h('span', { class: 'font-semibold text-gray-900' }, row.getValue('symbol')),
  },
  {
    accessorKey: 'exchange',
    header: 'Primary Exchange',
    cell: ({ row }) => h('span', { class: 'text-gray-600' }, row.getValue('exchange') || '-'),
  },
  {
    accessorKey: 'action',
    header: 'Action',
    cell: ({ row }) => {
      const action = row.getValue('action')
      const colorClass = action === 'BUY' ? 'text-green-600 bg-green-50' : 'text-red-600 bg-red-50'
      return h('span', { class: `font-semibold px-2 py-1 rounded ${colorClass}` }, action)
    },
  },
  {
    accessorKey: 'quantity',
    header: 'Quantity',
    cell: ({ row }) => h('span', { class: 'font-medium' }, row.getValue('quantity')),
  },
  {
    accessorKey: 'status',
    header: 'Status',
    cell: ({ row }) => {
      const status = row.getValue('status') as string
      const colorClass = getStatusColor(status)
      return h('span', { class: `font-medium px-2 py-1 rounded ${colorClass}` }, status)
    },
  },
]

const getStatusColor = (status: string) => {
  switch (status?.toLowerCase()) {
    case 'filled':
      return 'text-green-600 bg-green-50'
    case 'presubmitted':
    case 'pendingsubmit':
    case 'submitted':
      return 'text-yellow-600 bg-yellow-50'
    case 'cancelled':
    case 'canceled':
      return 'text-gray-600 bg-gray-100'
    case 'error':
    case 'inactive':
      return 'text-red-600 bg-red-50'
    default:
      return 'text-blue-600 bg-blue-50'
  }
}
</script>

<template>
  <div class="trades-history-list">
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
        name="i-lucide-inbox"
        class="size-12 text-gray-400 mx-auto mb-3"
      />
      <p class="text-gray-600 font-medium">
        No trades available
      </p>
      <p class="text-sm text-gray-500 mt-1">
        Trades will appear here when received from IB Gateway
      </p>
    </div>

    <div
      v-else
      class="overflow-x-auto"
    >
      <UTable
        :data="trades"
        :columns="columns"
      />
    </div>
  </div>
</template>
