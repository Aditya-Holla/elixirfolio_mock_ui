<script setup lang="ts">
import { h } from 'vue'
import type { TableColumn, TableRow } from '@nuxt/ui'

const props = withDefaults(defineProps<{
  allocations: object[]
}>(), {})

const columns: TableColumn<T>[] = [
  {
    accessorKey: 'id',
    header: 'ID',
  },
  {
    accessorKey: 'name',
    header: 'Name',
  },
  {
    accessorKey: 'type',
    header: 'Type',
  },

  {
    accessorKey: 'allocation',
    header: () => h('div', { class: 'text-right' }, 'Allocation %'),
    footer: ({ column }) => {
      const total = column
        .getFacetedRowModel()
        .rows.reduce(
          (acc: number, row: TableRow<object>) => acc + Number.parseFloat(row.getValue('allocation')),
          0,
        )

      const formatted = Number.isNaN(total) ? '-' : Number(total * 100).toFixed(2)

      return h('div', { class: 'text-right font-medium' }, `Total Allocation: ${formatted}`)
    },
    cell: ({ row }) => {
      const cashPercentage = Number.parseFloat(row?.original?.allocation)
      return h('div', { class: 'text-right font-medium' }, Number.isNaN(cashPercentage) ? '-' : Number(cashPercentage * 100).toFixed(2))
    },

  },
]
</script>

<template>
  <div>
    <h3 class="text-lg font-bold">
      Allocations
    </h3>
    <UTable
      :data="allocations"
      :columns="columns"
      class="flex-1"
    />
  </div>
</template>
