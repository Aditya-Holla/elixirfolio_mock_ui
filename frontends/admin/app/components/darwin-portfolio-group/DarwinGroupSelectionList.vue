<script setup lang="ts">
const entities = defineModel('entities', { type: Array, default: [] })

const entitiesTable = useTemplateRef('entitiesTableRef')
const columnPinning = ref({
  left: ['select', 'id'],
  right: ['actions'],
})
const options = {
  params: {
  },
  filters: {
    term: '',
    engine: '4,5',
  },
}

const comparator = (row: object, selectedItem: object) => {
  return row?.original?.id == selectedItem?.id
}

const onSelectionChangeCallback = (_selectedItems: object[]) => {
  entities.value = new Array(..._selectedItems)
}

const { rowSelection, selectedItems } = useTableSelector(entitiesTable, comparator, onSelectionChangeCallback)

const columns: TableColumn<T>[] = [
  useSelectColumn(),
  {
    accessorKey: 'id',
    header: 'ID',
  },
  {
    accessorKey: 'name',
    header: 'Name',
  },
  {
    accessorKey: 'core_player_type.name',
    header: 'Core Player Type',
  },
  {
    accessorKey: 'engine.name',
    header: 'Engine',
  },
  {
    accessorKey: 'portfolios_count',
    header: () => h('div', { class: 'text-right' }, 'No. of Portfolios'),
    cell: ({ row }) => {
      const formatted = Number.parseFloat(row.getValue('portfolios_count'))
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
      :uri="`/darwin-portfolio-groups`"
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
