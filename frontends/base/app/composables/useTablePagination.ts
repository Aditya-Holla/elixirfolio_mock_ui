import type { TemplateRef } from 'vue'

export default function (tableRef: TemplateRef) {
  const totalItems = computed(() => tableRef.value?.tableApi?.getFilteredRowModel().rows.length)
  const pageCount = computed(() => tableRef.value?.tableApi?.getPageCount())
  const perPage = computed({
    get() {
      return tableRef.value?.tableApi?.getState().pagination.pageSize
    },
    set(_perPage) {
      tableRef.value?.tableApi?.setPageSize(_perPage)
    },
  })

  const currentPage = computed({
    get() {
      return (tableRef.value?.tableApi?.getState().pagination.pageIndex || 0) + 1
    },
    set(_currentPage) {
      tableRef.value?.tableApi?.setPageIndex(_currentPage - 1)
    },
  })

  const hasPreviousPage = computed(() => currentPage.value > 1)
  const hasNextPage = computed(() => currentPage.value < pageCount.value)

  const nextPage = () => {
    if (hasNextPage.value) {
      currentPage.value++
    }
  }

  const previousPage = () => {
    if (hasPreviousPage.value) {
      currentPage.value--
    }
  }

  return { currentPage, totalItems, perPage, pageCount, hasNextPage, hasPreviousPage, nextPage, previousPage }
}
