<script setup lang="ts">
import type { DropdownMenuItem, TableColumn } from '@nuxt/ui'
import { DeleteModal } from '#components'

const UBadge = resolveComponent('UBadge')
const UButton = resolveComponent('UButton')
const UDropdownMenu = resolveComponent('UDropdownMenu')
const NuxtLink = resolveComponent('NuxtLink')

const sessionAppTable = useTemplateRef('sessionAppTableRef')
const toast = useToast()
const overlay = useOverlay()

// --- Selection tracking ---
const rowSelection = ref<Record<string, boolean>>({})
const pageData = shallowRef<any[]>([])

// Keep pageData in sync with AppTable's fetched data
watchEffect(() => {
  const data = (sessionAppTable.value as any)?.data?.data
  if (Array.isArray(data)) pageData.value = data
})

const hasSelection = computed(() => Object.values(rowSelection.value).some(Boolean))

const selectedIds = computed<number[]>(() =>
  Object.entries(rowSelection.value)
    .filter(([, selected]) => selected)
    .map(([index]) => pageData.value[Number(index)]?.id)
    .filter(Boolean),
)

// --- Status config ---
const statusConfig: Record<string, { color: string, label: string }> = {
  connecting: { color: 'warning', label: 'Connecting' },
  connected: { color: 'success', label: 'Connected' },
  idle: { color: 'info', label: 'Idle' },
  terminated: { color: 'neutral', label: 'Terminated' },
  error: { color: 'error', label: 'Error' },
}

// --- Modals ---
const stopModal = overlay.create(DeleteModal, { props: { title: 'Stop Session', buttonLabel: 'Stop', message: 'Are you sure you want to stop the session?', buttonIcon: 'i-material-symbols-stop-circle-outline-rounded' } })

// --- Actions ---
const onRefresh = () => {
  sessionAppTable.value?.refresh()
  rowSelection.value = {}
}

const onStop = async (row: any) => {
  const isConfirmed = await stopModal.open({ title: 'Stop Session' })
  if (!isConfirmed) return
  try {
    await usePost(`/ib-gateway/trading-bots/sessions/${row?.id}/stop`)
    toast.add({ title: 'Success', description: 'Session stopped.', color: 'success' })
    onRefresh()
  }
  catch { toast.add({ title: 'Error', description: 'Failed to stop session.', color: 'error' }) }
}

const onBulkStop = async () => {
  const isConfirmed = await stopModal.open({ title: `Stop ${selectedIds.value.length} Session(s)` })
  if (!isConfirmed) return
  try {
    await usePost('/ib-gateway/trading-bots/sessions/bulk-stop', { ids: selectedIds.value })
    toast.add({ title: 'Success', description: `${selectedIds.value.length} session(s) stopped.`, color: 'success' })
    onRefresh()
  }
  catch { toast.add({ title: 'Error', description: 'Failed to stop sessions.', color: 'error' }) }
}

// --- Table columns ---
const getActionItems = (row: any): DropdownMenuItem[] => {
  const isActive = ['connecting', 'connected', 'idle'].includes(row.original?.status)
  return [
    { type: 'label', label: 'Actions' },
    { label: 'Stop', icon: 'i-material-symbols-stop-circle-outline-rounded', class: '[&>span:first-child]:text-red-500', disabled: !isActive, onSelect() { onStop(row.original) } },
  ]
}

const actionList = (row: any) =>
  h('div', { class: 'text-right' },
    h(UDropdownMenu, {
      'content': { align: 'end' },
      'items': getActionItems(row),
      'aria-label': 'Actions dropdown',
    }, () => h(UButton, {
      'icon': 'i-lucide-ellipsis-vertical',
      'color': 'neutral',
      'variant': 'ghost',
      'class': 'ml-auto',
      'size': 'xs',
      'aria-label': 'Actions dropdown',
    })),
  )

const columns: TableColumn<any>[] = [
  useSelectColumn(),
  {
    accessorKey: 'user_id',
    header: 'User',
    cell: ({ row }: any) => h(NuxtLink, {
      to: `/users/${row.original?.user_id}`,
      class: 'underline',
      innerHTML: row.original?.user?.name ?? row.original?.user_id,
    }),
  },
  { accessorKey: 'ib_username', header: 'IB Username' },
  {
    accessorKey: 'status',
    header: 'Status',
    cell: ({ row }: any) => {
      const s = row.original?.status ?? 'unknown'
      const cfg = statusConfig[s] ?? { color: 'neutral', label: s }
      return h(UBadge, { label: cfg.label, color: cfg.color, variant: 'subtle', size: 'sm' })
    },
  },
  {
    accessorKey: 'instance_id',
    header: 'Task ID',
    cell: ({ row }: any) => h('span', { class: 'font-mono text-xs', innerHTML: row.original?.instance_id ?? '-' }),
  },
  {
    accessorKey: 'public_ip',
    header: 'Public IP',
    cell: ({ row }: any) => h('span', { innerHTML: row.original?.public_ip ?? '-' }),
  },
  {
    accessorKey: 'connected_at',
    header: 'Connected At',
    cell: ({ row }: any) => h('span', {
      innerHTML: row.original?.connected_at ? new Date(row.original.connected_at).toLocaleString() : '-',
    }),
  },
  {
    accessorKey: 'last_activity_at',
    header: 'Last Activity',
    cell: ({ row }: any) => h('span', {
      innerHTML: row.original?.last_activity_at ? new Date(row.original.last_activity_at).toLocaleString() : '-',
    }),
  },
  {
    accessorKey: 'terminated_at',
    header: 'Terminated At',
    cell: ({ row }: any) => h('span', {
      innerHTML: row.original?.terminated_at ? new Date(row.original.terminated_at).toLocaleString() : '-',
    }),
  },
  { id: 'actions', cell: ({ row }: any) => actionList(row) },
]

const columnPinning = ref({ left: ['select'], right: ['actions'] })

const bulkDropdownOptions = computed<DropdownMenuItem[]>(() => [
  { label: 'Stop Selected', icon: 'i-material-symbols-stop-circle-outline-rounded', class: '[&>span:first-child]:text-red-500', onSelect: () => onBulkStop() },
])
</script>

<template>
  <AppTable
    ref="sessionAppTableRef"
    uri="/ib-gateway/trading-bots/sessions"
    disable-search
    :options="{ asyncOptions: { server: false } }"
  >
    <template #actions="{ loading }">
      <div class="flex items-center gap-2 ml-auto">
        <UDropdownMenu
          v-if="hasSelection"
          :items="bulkDropdownOptions"
        >
          <UButton
            :label="`Bulk Actions (${selectedIds.length})`"
            variant="outline"
            color="neutral"
          />
        </UDropdownMenu>

        <UButton
          color="neutral"
          variant="ghost"
          icon="i-lucide-refresh-cw"
          :loading="loading"
          loading-icon="i-lucide-refresh-cw"
          @click.stop="onRefresh"
        />
      </div>
    </template>

    <template #list-view="{ data, loading, status }">
      <UTable
        v-model:row-selection="rowSelection"
        :column-pinning="columnPinning"
        :loading="loading"
        sticky
        :data="data"
        :columns="columns"
        :class="{ 'opacity-30': status === 'pending' }"
      />
    </template>
  </AppTable>
</template>
