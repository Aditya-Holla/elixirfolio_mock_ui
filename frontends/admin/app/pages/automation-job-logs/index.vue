<script setup lang="ts">
useBreadcrumb([{ label: 'Automation Jobs' }])

const UButton = resolveComponent('UButton')
const NuxtLink = resolveComponent('NuxtLink')
const UBadge = resolveComponent('UBadge')

const rowSelection = ref({})
const selectedLog = ref(null)
const isModalOpen = ref(false)

const sorting = ref([
  { id: 'created_at', desc: true },
])

const columnPinning = ref({
  left: ['select', 'name'],
  right: ['actions'],
})

const JOB_NAMES = [
  { label: 'All', value: '' },
  { label: 'Player Allocation', value: 'Automation player allocation job failed' },
  { label: 'Darwin Portfolio Group', value: 'Automation darwin-portfolio group process job failed' },
  { label: 'Portfolio & Signal Account', value: 'Automation Portfolio And Signal Account Process Job failed' },
  { label: 'Send Email Allocations', value: 'send-email-allocations' },
  { label: 'Generate User Allocations', value: 'generate-user-email-allocations' },
  { label: 'Process Email Allocations', value: 'send-user-email-allocations' },
]

const onViewError = (log: any) => {
  selectedLog.value = log
  isModalOpen.value = true
}

const columns = [
  useSelectColumn(),
  {
    accessorKey: 'name',
    header: 'Job Name',
    cell: ({ row }) => h(UBadge, {
      label: row.original?.name,
      size: 'sm',
      color: 'neutral',
      variant: 'subtle',
    }),
  },
  {
    accessorKey: 'user',
    header: 'User',
    cell: ({ row }) => row.original?.user
      ? h(NuxtLink, {
          to: `/users/${row.original.user_id}`,
          innerHTML: row.original.user.name,
          class: 'underline',
        })
      : h('span', { innerHTML: '-' }),
  },
  {
    accessorKey: 'meta',
    header: 'Period',
    cell: ({ row }) => h('span', {
      innerHTML: row.original?.meta?.period ?? '-',
    }),
  },
  {
    accessorKey: 'created_at',
    header: ({ column }) => {
      const isSorted = column.getIsSorted()
      return h(UButton, {
        color: 'neutral',
        variant: 'ghost',
        label: 'Failed At',
        icon: isSorted
          ? isSorted === 'asc' ? 'i-lucide-arrow-up-narrow-wide' : 'i-lucide-arrow-down-wide-narrow'
          : 'i-lucide-arrow-up-down',
        class: '-mx-2.5',
        onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      })
    },
  },
  {
    id: 'actions',
    cell: ({ row }) => h('div', { class: 'text-right' }, h(UButton, {
      label: 'View Error',
      size: 'xs',
      color: 'neutral',
      variant: 'subtle',
      onClick: (e: Event) => {
        e.stopPropagation()
        onViewError(row.original)
      },
    })),
  },
]

const options = {
  params: {},
  filters: {
    name: '',
  },
}
</script>

<template>
  <UContainer class="py-4">
    <div class="flex justify-between items-center">
      <h1 class="font-bold text-3xl">
        Automation Jobs
      </h1>
    </div>

    <AppTable
      uri="/automation-job-logs"
      :show-filters="true"
      is-search-disabled
      :options="options"
    >
      <template #filters="{ filters }">
        <USelect
          v-model="filters.name"
          :items="JOB_NAMES"
          placeholder="Filter by job"
          class="w-72"
        />
      </template>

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
        />
      </template>
    </AppTable>

    <UModal v-model:open="isModalOpen" title="Error Details" description=" ">
      <template #body>
        <div v-if="selectedLog" class="space-y-4">
          <div class="flex items-center gap-2">
            <span class="text-sm text-dimmed">Job</span>
            <UBadge
              :label="selectedLog.name"
              color="neutral"
              variant="subtle"
              size="sm"
            />
          </div>

          <div class="space-y-1">
            <p class="text-sm font-medium">
              Error Message
            </p>
            <p class="text-sm">
              {{ selectedLog.error_message?.message ?? '-' }}
            </p>
          </div>

          <div v-if="selectedLog.error_message?.context" class="space-y-1">
            <p class="text-sm font-medium">
              Context
            </p>
            <pre class="text-xs bg-elevated rounded p-3 overflow-auto">{{ JSON.stringify(selectedLog.error_message.context, null, 2) }}</pre>
          </div>

          <div v-if="selectedLog.meta" class="space-y-1">
            <p class="text-sm font-medium">
              Meta
            </p>
            <pre class="text-xs bg-elevated rounded p-3 overflow-auto">{{ JSON.stringify(selectedLog.meta, null, 2) }}</pre>
          </div>

          <div class="flex justify-between text-xs text-dimmed">
            <span>User: {{ selectedLog.user?.name ?? '-' }}</span>
            <span>{{ selectedLog.created_at }}</span>
          </div>
        </div>
      </template>
    </UModal>
  </UContainer>
</template>
