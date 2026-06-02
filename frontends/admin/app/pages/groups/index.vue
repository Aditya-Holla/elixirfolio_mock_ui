<script setup lang="ts">
import type { DropdownMenuItem, TableColumn } from '@nuxt/ui'
import { GroupModal, DeleteModal } from '#components'

useBreadcrumb([{ label: 'Groups' }])

const UDropdownMenu = resolveComponent('UDropdownMenu')
const UButton = resolveComponent('UButton')
const groupTable = useTemplateRef('groupTableRef')
const router = useRouter()
const toast = useToast()
const overlay = useOverlay()

const rowSelection = ref({})

const groupModal = overlay.create(GroupModal, {
  props: {
    group: null,
  },
})

const deleteModal = overlay.create(DeleteModal, {
  props: {
    title: 'Delete Group',
  },
})

const onCreate = async () => {
  const isSuccess = await groupModal.open({
    group: null,
  })

  if (isSuccess) {
    groupTable.value?.refresh()
  }
}

const onEdit = async (group: object) => {
  const isSuccess = await groupModal.open({
    group,
  })

  if (isSuccess) {
    groupTable.value?.refresh()
  }
}

const onDelete = async (group: object) => {
  const isConfirmed = await deleteModal.open({
    group: null,
  })

  if (!isConfirmed) {
    return
  }

  try {
    await useDelete(`/groups/${group?.id}`)
  }
  catch {
    toast.add({ title: 'Error', description: 'Failed to delete the group.', color: 'error' })
    return
  }

  toast.add({ title: 'Success', description: 'Group deleted.', color: 'success' })
  groupTable.value?.refresh()
}

const getActionItems = (row): DropdownMenuItem[] => {
  return [
    {
      type: 'label',
      label: 'Actions',
    },
    {
      label: 'Edit',
      icon: 'i-lucide-pencil',
      onSelect() {
        onEdit(row.original)
      },
    },
    {
      type: 'separator',
    },
    {
      label: 'Delete',
      color: 'error',
      icon: 'i-lucide-trash',
      onSelect() {
        onDelete(row.original)
      },
    },
  ]
}

const actionList = (row) => {
  return h(
    'div',
    { class: 'text-right' },
    h(
      UDropdownMenu,
      {
        'content': {
          align: 'end',
        },
        'items': getActionItems(row),
        'aria-label': 'Actions dropdown',
      },
      () =>
        h(UButton, {
          'icon': 'i-lucide-ellipsis-vertical',
          'color': 'neutral',
          'variant': 'ghost',
          'class': 'ml-auto',
          'size': 'xs',
          'aria-label': 'Actions dropdown',
        }),
    ),
  )
}

const columns: TableColumn<T>[] = [
  useSelectColumn(),
  {
    accessorKey: 'name',
    header: 'Name',
  },
  {
    accessorKey: 'code',
    header: 'Code',
  },
  {
    id: 'actions',
    cell: ({ row }) => {
      return actionList(row)
    },
  },
]

const columnPinning = ref({
  left: ['select', 'name'],
  right: ['actions'],
})

const onRowSelect = (_e: Event, row: any) => {
  const rowData = row?.original
  router.push(`/groups/${rowData?.id}`)
}

const options = {
  params: {
  },
  filters: {
    term: '',
  },
}
</script>

<template>
  <UContainer class="py-4">
    <div class="flex justify-between items-center">
      <h1 class="font-bold text-3xl">
        Groups
      </h1>
      <UButton
        label="Add Group"
        color="neutral"
        variant="subtle"
        @click.stop="onCreate"
      />
    </div>

    <AppTable
      ref="groupTableRef"
      uri="/groups"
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
