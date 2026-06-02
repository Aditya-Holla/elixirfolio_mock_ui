<script setup lang="ts">
useBreadcrumb([{ label: 'News Letter Subscriptions' }])

const UButton = resolveComponent('UButton')
const router = useRouter()

const columns = [
  useSelectColumn(),
  {
    accessorKey: 'email',
    header: 'Email',
  },
  {
    accessorKey: 'created_at',
    header: ({ column }) => {
      const isSorted = column.getIsSorted()

      return h(UButton, {
        color: 'neutral',
        variant: 'ghost',
        label: 'Created On',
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
  left: ['select', 'email'],
  right: ['created_at', 'actions'],
})

const options = {
  params: {
  },
  filters: {
    term: '',
  },
}

const onRowSelect = (_e: Event, row: any) => {
  const rowData = row?.original
  router.push(`/news-letter-subscriptions/${rowData?.id}`)
}
</script>

<template>
  <UContainer class="py-4">
    <div class="flex justify-between items-center">
      <h1 class="font-bold text-3xl">
        News Letter Subscriptions
      </h1>
    </div>

    <AppTable
      uri="/news-letter-subscriptions"
      is-hide-filters
      :options="options"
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
