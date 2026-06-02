<script setup lang="ts">
const props = defineProps<{
  listingId: number
  comparator?: (row: object, selectedItem: object) => boolean
}>()

const entities = defineModel('entities', { type: Array, default: [] })
const entitiesTable = useTemplateRef('entitiesTableRef')
const entitiesAddTable = useTemplateRef('entitiesAddTableRef')
const columnPinning = ref({
  left: ['select', 'name'],
  right: ['actions'],
})
const options = {
  params: {
    include: 'entity',
  },
  filters: {
    term: '',
  },
}

const onSelectionChangeCallback = (_selectedItems: object[]) => {
  entities.value = new Array(..._selectedItems)
}

const defaultComparator = (row: object, selectedItem: object): boolean => {
  return row?.original?.entity?.id == selectedItem?.entity?.id
}

const _comparator = props.comparator || defaultComparator

const { rowSelection, selectedItems } = useTableSelector(entitiesTable, _comparator, onSelectionChangeCallback)

const columns: TableColumn<T>[] = [
  useSelectColumn(),
  {
    accessorKey: 'entity.name',
    header: 'Name',
  },
  {
    accessorKey: 'cagr',
    header: () => h('div', { class: 'text-right' }, 'CAGR'),
    cell: ({ row }) => {
      const metricsValue = Number.parseFloat(row.getValue('cagr'))
      const formatted = `${metricsValue.toFixed(2)} %`
      return h('div', { class: 'text-right font-medium' }, formatted)
    },
  },
  {
    accessorKey: 'standard_deviation',
    header: () => h('div', { class: 'text-right' }, 'Std. Deviation'),
    cell: ({ row }) => {
      const metricsValue = Number.parseFloat(row.getValue('standard_deviation'))
      const formatted = `${metricsValue.toFixed(2)} %`
      return h('div', { class: 'text-right font-medium' }, formatted)
    },
  },
  {
    accessorKey: 'max_draw_down',
    header: () => h('div', { class: 'text-right' }, 'Max DrawDown'),
    cell: ({ row }) => {
      const metricsValue = Number.parseFloat(row.getValue('max_draw_down'))
      const formatted = `${metricsValue.toFixed(2)} %`
      return h('div', { class: 'text-right font-medium' }, formatted)
    },
  },
  {
    accessorKey: 'sharpe_ratio',
    header: () => h('div', { class: 'text-right' }, 'Sharpe Ratio'),
    cell: ({ row }) => {
      const metricsValue = Number.parseFloat(row.getValue('sharpe_ratio'))
      const formatted = metricsValue.toFixed(2)
      return h('div', { class: 'text-right font-medium' }, formatted)
    },
  },
  {
    accessorKey: 'mar_ratio',
    header: () => h('div', { class: 'text-right' }, 'MAR Ratio'),
    cell: ({ row }) => {
      const metricsValue = Number.parseFloat(row.getValue('mar_ratio'))
      const formatted = metricsValue.toFixed(2)
      return h('div', { class: 'text-right font-medium' }, formatted)
    },
  },
]

onMounted(() => {
  selectedItems.value = new Array(...entities.value)
})
</script>

<template>
  <div>
    <AppTable
      ref="entitiesAddTableRef"
      :uri="`/listings/${listingId}/entities`"
      is-hide-filters
      :options="options"
    >
      <template #list-view="{ data, loading, status }">
        <UTable
          ref="entitiesTableRef"
          v-model:row-selection="rowSelection"
          :column-pinning="columnPinning"
          :loading="loading"
          sticky
          :class="{ 'opacity-30': status === 'pending' }"
          :data="data"
          :columns="columns"
        />
      </template>
    </AppTable>
  </div>
</template>
