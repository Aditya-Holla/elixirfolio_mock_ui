<script setup lang="ts">
useBreadcrumb([{ label: 'Users' }])
const UButton = resolveComponent('UButton')
const router = useRouter()

const usersTable = useTemplateRef('usersTableRef')

const columns = [
  useSelectColumn(),
  {
    accessorKey: 'name',
    header: 'Name',
  },
  {
    accessorKey: 'email',
    header: 'Email',
  },
  {
    accessorKey: 'created_at',
    header: 'Created On',
  },
]

const rowSelection = ref([])

const columnPinning = ref({
  left: ['select', 'name'],
  right: ['actions'],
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
  router.push(`/users/${rowData?.id}`)
}
</script>

<template>
  <UContainer class="py-4">
    <div class="flex justify-between items-center">
      <h1 class="font-bold text-3xl">
        Users
      </h1>
    </div>

    <AppTable
      ref="usersTableRef"
      uri="/users"
      is-hide-filters
      :options="options"
      class="mt-4"
    >
      <template #list-view="{ data, loading, status }">
        <UTable
          v-model:row-selection="rowSelection"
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
