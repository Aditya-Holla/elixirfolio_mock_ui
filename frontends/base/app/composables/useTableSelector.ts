import type { TemplateRef } from 'vue'

export default function (tableRef: TemplateRef, comparator: TableSelectorComparator, tableSelectorCallback: TableSelectorCallback = () => {}): TableSelectorParams {
  const selectedItems = ref([])
  const lastSelectedItems = ref([])

  const rowSelection = computed({
    get() {
      const currentlySelected = tableRef.value?.tableApi?.getFilteredRowModel().rows
        .filter((row) => {
          const isSelected = selectedItems.value.find((selectedItem) => {
            return comparator(row, selectedItem)
          })

          return isSelected
        })

      const item = {}
      currentlySelected?.forEach((row) => {
        item[row.id] = true
      })

      lastSelectedItems.value = currentlySelected
      return item
    },
    set(newSelectedRows) {
      onSelectionChanged(newSelectedRows)
    },
  })

  const onSelectionChanged = (selectedRows: object) => {
    const selectedRowIds = Object.keys(selectedRows)

    const _selectedItems = tableRef.value?.tableApi?.getFilteredRowModel().rows
      .filter((row: object) => selectedRowIds.includes(row?.id))

    const _deselectedItems = lastSelectedItems.value.filter(row => !selectedRowIds.includes(row?.id))

    _selectedItems.forEach((row) => {
      const selectedItemExist = selectedItems.value.findIndex((selectedItem) => {
        return comparator(row, selectedItem)
      })

      if (selectedItemExist == -1) {
        selectedItems.value.push(row.original)
      }
    })

    _deselectedItems.forEach((row) => {
      const index = selectedItems.value.findIndex((selectedItem) => {
        return comparator(row, selectedItem)
      })

      if (index > -1) {
        selectedItems.value.splice(index, 1)
      }
    })

    lastSelectedItems.value = _selectedItems

    tableSelectorCallback(selectedItems.value)
  }

  const deSelectAll = () => {
    rowSelection.value = {}
  }

  const selectAll = () => {
    rowSelection.value = tableRef.value?.tableApi?.getPaginationRowModel()?.rowsById || {}
  }

  return {
    rowSelection,
    selectedItems,
    deSelectAll,
    selectAll,
  }
}
