<script setup lang="ts">
import type { DropdownMenuItem, TableColumn } from '@nuxt/ui'
import { DeleteModal } from '#components'

const UBadge = resolveComponent('UBadge')
const UButton = resolveComponent('UButton')
const UDropdownMenu = resolveComponent('UDropdownMenu')
const NuxtLink = resolveComponent('NuxtLink')

const toast = useToast()
const overlay = useOverlay()

// --- Selection ---
const rowSelection = ref<Record<string, boolean>>({})
const { data, status, refresh } = useResource('/ib-gateway/trading-bots/list-all')
const sessions = computed(() => data.value?.data ?? [])

const hasSelection = computed(() => Object.values(rowSelection.value).some(Boolean))
const selectedTaskIds = computed<string[]>(() =>
  Object.entries(rowSelection.value)
    .filter(([, selected]) => selected)
    .map(([index]) => sessions.value[Number(index)]?.task_id)
    .filter(Boolean),
)

// --- Status config ---
const statusConfig: Record<string, { color: string, label: string }> = {
  RUNNING: { color: 'success', label: 'Running' },
  ACTIVATING: { color: 'success', label: 'Activating' },
  PENDING: { color: 'warning', label: 'Pending' },
  PROVISIONING: { color: 'warning', label: 'Provisioning' },
  DEACTIVATING: { color: 'error', label: 'Deactivating' },
  DEPROVISIONED: { color: 'error', label: 'Deprovisioned' },
  STOPPED: { color: 'error', label: 'Stopped' },
}

// --- Modals ---
const stopModal = overlay.create(DeleteModal, { props: { title: 'Stop Task', buttonLabel: 'Stop', message: 'Are you sure you want to stop?', buttonIcon: 'i-material-symbols-stop-circle-outline-rounded' } })

// --- Actions ---
const onStop = async (row: any) => {
  const isConfirmed = await stopModal.open({ title: 'Stop Task' })
  if (!isConfirmed) return
  try {
    await usePost(`/ib-gateway/trading-bots/tasks/${encodeURIComponent(row?.task_id)}/stop`)
    toast.add({ title: 'Success', description: 'Task stopped.', color: 'success' })
    rowSelection.value = {}
    await refresh()
  }
  catch { toast.add({ title: 'Error', description: 'Failed to stop task.', color: 'error' }) }
}

const onBulkStop = async () => {
  const isConfirmed = await stopModal.open({ title: `Stop ${selectedTaskIds.value.length} Task(s)` })
  if (!isConfirmed) return
  try {
    await usePost('/ib-gateway/trading-bots/tasks/bulk-stop', { task_ids: selectedTaskIds.value })
    toast.add({ title: 'Success', description: `${selectedTaskIds.value.length} task(s) stopped.`, color: 'success' })
    rowSelection.value = {}
    await refresh()
  }
  catch { toast.add({ title: 'Error', description: 'Failed to stop tasks.', color: 'error' }) }
}

// --- Columns ---
const getActionItems = (row: any): DropdownMenuItem[] => {
  const isStoppable = !['STOPPED', 'DEPROVISIONED', 'DEACTIVATING'].includes(row.original?.status)
  return [
    { type: 'label', label: 'Actions' },
    { label: 'Stop', icon: 'i-material-symbols-stop-circle-outline-rounded', class: '[&>span:first-child]:text-red-500', disabled: !isStoppable, onSelect() { onStop(row.original) } },
  ]
}

const actionCell = (row: any) =>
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
    accessorKey: 'task_id',
    header: 'Task ID',
    cell: ({ row }: any) => h('span', { class: 'font-mono text-xs', innerHTML: row.original?.task_id }),
  },
  {
    accessorKey: 'status',
    header: 'Status',
    cell: ({ row }: any) => {
      const s = row.original?.status ?? 'UNKNOWN'
      const cfg = statusConfig[s] ?? { color: 'neutral', label: s }
      return h(UBadge, { label: cfg.label, color: cfg.color, variant: 'subtle', size: 'sm' })
    },
  },
  {
    accessorKey: 'cpu',
    header: 'CPU',
    cell: ({ row }: any) => h('span', { innerHTML: row.original?.cpu ? `${row.original.cpu} vCPU` : '-' }),
  },
  {
    accessorKey: 'memory',
    header: 'Memory',
    cell: ({ row }: any) => h('span', { innerHTML: row.original?.memory ? `${row.original.memory} MB` : '-' }),
  },
  {
    accessorKey: 'created_at',
    header: 'Started At',
    cell: ({ row }: any) => h('span', {
      innerHTML: row.original?.created_at ? new Date(row.original.created_at).toLocaleString() : '-',
    }),
  },
  {
    accessorKey: 'last_activity',
    header: 'Last Activity',
    cell: ({ row }: any) => h('span', {
      innerHTML: row.original?.last_activity ? new Date(row.original.last_activity).toLocaleString() : '-',
    }),
  },
  { id: 'actions', cell: ({ row }: any) => actionCell(row) },
]

const columnPinning = ref({ left: ['select'], right: ['actions'] })

const bulkDropdownOptions = computed<DropdownMenuItem[]>(() => [
  { label: 'Stop Selected', icon: 'i-material-symbols-stop-circle-outline-rounded', class: '[&>span:first-child]:text-red-500', onSelect: () => onBulkStop() },
])
</script>

<template>
  <div>
    <div class="flex items-center justify-end gap-2 mb-4">
      <UDropdownMenu
        v-if="hasSelection"
        :items="bulkDropdownOptions"
      >
        <UButton
          :label="`Bulk Actions (${selectedTaskIds.length})`"
          variant="outline"
          color="neutral"
        />
      </UDropdownMenu>

      <UButton
        icon="i-lucide-refresh-cw"
        color="neutral"
        variant="ghost"
        :loading="status === 'pending'"
        loading-icon="i-lucide-refresh-cw"
        @click="refresh"
      />
    </div>

    <UTable
      v-model:row-selection="rowSelection"
      :column-pinning="columnPinning"
      :loading="status === 'pending'"
      sticky
      :data="sessions"
      :columns="columns"
      :class="{ 'opacity-30': status === 'pending' }"
    />
  </div>
</template>
