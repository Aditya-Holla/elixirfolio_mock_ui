<template>
  <UTable
    :columns="columns"
    :data="_positions"
  />
</template>

<script setup lang="ts">
interface Position {
  quantity: number
  price?: { latest: number }
  contract?: { symbol: string, type: string }
}

interface Portfolio {
  current_net_liquidation?: string
  net_liquidation?: string
}

const props = defineProps<{
  positions: Position[]
  portfolio: Portfolio
}>()

const columns = [
  { accessorKey: 'symbol', header: 'Symbol' },
  { accessorKey: 'type', header: 'Type' },
  {
    accessorKey: 'allocation',
    header: () => h('div', { class: 'text-right' }, 'Allocation %'),
    cell: ({ row }) => h('div', { class: 'text-right' }, row.getValue('allocation')),
  },
]

const _positions = computed(() => {
  const netLiquidation = parseFloat(props.portfolio?.current_net_liquidation || props.portfolio?.net_liquidation || '0')

  return props.positions
    .filter(position => position.quantity != 0)
    .map((position) => {
      const closePrice = position.price
      const allocationAmount = closePrice != null ? position.quantity * closePrice.latest : null

      return {
        symbol: position.contract?.symbol,
        type: position.contract?.type,
        allocation: allocationAmount != null ? `${((allocationAmount / netLiquidation) * 100).toFixed(2)} %` : '-',
      }
    })
})
</script>
