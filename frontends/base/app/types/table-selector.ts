export type TableSelectorComparator = (row: object, selectedItem: object) => boolean

export type TableSelectorCallback = (selectedItems: object[]) => void

export type TableRowSelection = {
  [key: string]: boolean
}

export interface TableSelectorParams {
  rowSelection: WritableComputedRef<TableRowSelection>
  selectedItems: Ref<object[]>
  deSelectAll: () => void
  selectAll: () => void
}
