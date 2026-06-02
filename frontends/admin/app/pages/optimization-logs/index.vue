<script setup lang="ts">
useBreadcrumb([{ label: 'Optimization Logs' }])

const UButton = resolveComponent('UButton')
const NuxtLink = resolveComponent('NuxtLink')
const UBadge = resolveComponent('UBadge')

const router = useRouter()

const columns = [
  useSelectColumn(),
  {
    accessorKey: 'user_id',
    header: 'User Id',
    cell: ({ row }) => h(NuxtLink, {
      to: `/users/${row.original?.user_id}`,
      innerHTML: row.original?.user_id,
    }),
  },
  {
    accessorKey: 'is_successful',
    header: 'Execution Status',
    cell: ({ row }) => {
      const isSuccessful = Boolean(row.original?.is_successful)
      return h(UBadge, {
        label: isSuccessful ? 'success' : 'failed',
        size: 'sm',
        color: isSuccessful ? 'success' : 'error',
        variant: 'subtle',
      })
    },
  },
  {
    accessorKey: 'run_time',
    header: 'Run Time',
    cell: ({ row }) => h('span', {
      innerHTML: row.original?.run_time ? `${row.original?.run_time} seconds` : '-',
    }),

  },
  {
    accessorKey: 'created_at',
    header: ({ column }) => {
      const isSorted = column.getIsSorted()

      return h(UButton, {
        color: 'neutral',
        variant: 'ghost',
        label: 'Executed At',
        icon: isSorted
          ? isSorted === 'asc'
            ? 'i-lucide-arrow-up-narrow-wide'
            : 'i-lucide-arrow-down-wide-narrow'
          : 'i-lucide-arrow-up-down',
        class: '-mx-2.5',
        onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      })
    },
  },
]

const rowSelection = ref({})

const sorting = ref([
  {
    id: 'created_at',
    desc: true,
  },
])

const columnPinning = ref({
  left: ['select', 'user_id'],
  right: ['created_at', 'actions'],
})

const options = {
  params: {
  },
  filters: {
  },
}

const onRowSelect = (_e: Event, row: any) => {
  const rowData = row?.original
  router.push(`/optimization-logs/${rowData?.id}`)
}
</script>

<template>
  <UContainer class="py-4">
    <div class="flex justify-between items-center">
      <h1 class="font-bold text-3xl">
        Optimization Logs
      </h1>
    </div>

    <AppTable
      uri="/optimization-logs"
      is-hide-filters
      :options="options"
      is-search-disabled
      class="mt-4"
    >
      <template #list-view="{ data, loading, status }">
        <UTable
          v-model:row-selection="rowSelection"
          v-model:sorting="sorting"
          :column-pinning="columnPinning"
          :loading="loading"
          sticky
          :class="{ 'opacity-30': status === 'pending' }"
          :data="data"
          :columns="columns"
          @select="onRowSelect"
        />
      </template>
    </AppTable>
  </UContainer>
</template>
