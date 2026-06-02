<script setup lang="ts">
const entities = defineModel('entities', { type: Array, default: [] })

const groupTable = useTemplateRef('groupTableRef')

const columnPinning = ref({
  left: ['select', 'name'],
  right: ['actions'],
})

const options = {
  filters: {
    term: '',
  },
}

const comparator = (row: object, selectedItem: object) => {
  return row?.original?.id == selectedItem?.id
}

const onSelectionChangeCallback = (_selectedItems: object[]) => {
  entities.value = new Array(..._selectedItems)
}

const { rowSelection, selectedItems } = useTableSelector(groupTable, comparator, onSelectionChangeCallback)

const columns: TableColumn<T>[] = [
  useSelectColumn(),
  {
    accessorKey: 'name',
    header: 'Name',
  },
]

onMounted(() => {
  selectedItems.value = new Array(...entities.value)
})
</script>

<template>
  <div>
    <AppTable
      ref="groupAddTableRef"
      :uri="`/groups`"
      is-hide-filters
      :options="options"
    >
      <template #list-view="{ data, loading, status }">
        <UTable
          ref="groupTableRef"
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
