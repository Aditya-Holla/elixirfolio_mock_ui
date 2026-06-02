import { h } from 'vue'
import type { TableColumn } from '@nuxt/ui'
import { UCheckbox } from '#components'

export function useSelectColumn(cellClass?: string): TableColumn<unknown> {
  return {
    id: 'select',
    size: 32,
    header: ({ table }) => h(UCheckbox, {
      'modelValue': table.getIsSomePageRowsSelected() ? 'indeterminate' : table.getIsAllPageRowsSelected(),
      'onUpdate:modelValue': (v: unknown) => table.toggleAllPageRowsSelected(!!v),
      'ariaLabel': 'Select all',
    }),
    cell: ({ row }) => h(UCheckbox, {
      'modelValue': row.getIsSelected(),
      'onUpdate:modelValue': (v: unknown) => row.toggleSelected(!!v),
      'ariaLabel': 'Select row',
      'class': ['item-selector', cellClass],
    }),
  }
}
