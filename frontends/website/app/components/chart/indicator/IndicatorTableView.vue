<template>
  <UTable
    v-model:column-pinning="columnPinning"
    :data="indicators"
    :columns="columns"
  />
</template>

<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'

const props = withDefaults(defineProps<{
  indicators: Indicator[]
  fixedCount?: number
}>(), {
  fixedCount: 2,
})

const { isLessThenMedium } = useScreenBreakPoints()

const emit = defineEmits(['remove'])

const UButton = resolveComponent('UButton')

const columnPinning = ref({ left: ['name'] })

const leftMeta = { class: { th: 'text-left', td: 'text-left text-sm max-w-45 lg:max-w-none' } }
const rightMeta = { class: { th: 'text-right', td: 'text-right text-sm' } }

function metricCell(key: keyof Indicator) {
  return ({ row }: { row: { original: Indicator, index: number } }) => {
    const indicator = row.original
    if (indicator.cagr == null) return null
    const bold = row.index === 0 ? 'text-base font-bold' : ''
    return h('span', { class: bold }, indicator[key] as string)
  }
}

const columns = computed<TableColumn<Indicator>[]>(() => [
  {
    accessorKey: 'name',
    header: 'Name',
    meta: leftMeta,
    cell: ({ row }: { row: { original: Indicator, index: number } }) => {
      const indicator = row.original
      const index = row.index
      const bold = index === 0 ? 'text-base font-bold' : ''
      const children = [h('span', { class: 'truncate', title: indicator.name }, indicator.name)]

      if (index >= props.fixedCount) {
        children.push(h(UButton, {
          class: 'ml-2 lg:ml-4',
          variant: 'ghost',
          size: 'xs',
          icon: 'i-lucide-x',
          onClick: (e: Event) => {
            e.stopPropagation()
            emit('remove', index)
          },
        }))
      }

      return h('div', {
        class: `flex items-center min-w-0 overflow-hidden ${bold}`,
        style: { borderLeftWidth: '4px', borderLeftColor: indicator.color, paddingLeft: '6px' },
      }, children)
    },
  },
  {
    accessorKey: 'cagr',
    header: 'CAGR',
    meta: rightMeta,
    cell: ({ row }: { row: { original: Indicator, index: number } }) => {
      const indicator = row.original
      if (indicator.cagr == null) return h('span', { class: 'text-gray-400' }, 'Data not available.')
      const bold = row.index === 0 ? 'text-base font-bold' : ''
      return h('span', { class: bold }, indicator.cagr)
    },
  },
  {
    accessorKey: 'standardDeviation',
    header: isLessThenMedium.value ? 'Std. Dev' : 'Std. Deviation',
    meta: rightMeta,
    cell: metricCell('standardDeviation'),
  },
  {
    accessorKey: 'peakDrawDown',
    header: isLessThenMedium.value ? 'Peak DD' : 'Peak Draw-Down',
    meta: rightMeta,
    cell: metricCell('peakDrawDown'),
  },
  {
    accessorKey: 'sharpeRatio',
    header: isLessThenMedium.value ? 'Sharpe' : 'Sharpe Ratio',
    meta: rightMeta,
    cell: metricCell('sharpeRatio'),
  },
  {
    accessorKey: 'marRatio',
    header: isLessThenMedium.value ? 'MAR' : 'MAR Ratio',
    meta: rightMeta,
    cell: metricCell('marRatio'),
  },
])
</script>
