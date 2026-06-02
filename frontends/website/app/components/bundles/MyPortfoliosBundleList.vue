<script setup lang="ts">
import { UDropdownMenu, MetricRangeBar } from '#components'

const UButton = resolveComponent('UButton')

const { data, pending, refresh } = useResource('/darwin-saved-configurations', {
  immediate: false,
  params: { per_page: 999 },
})

const { isLoggedIn } = useAuth()
const toast = useToast()

onMounted(() => {
  if (isLoggedIn.value) refresh()
})

const onSelect = (entity: object) => {
  const { optimization_id, darwin_result } = entity?.latest_optimization ?? {}
  if (!optimization_id || !darwin_result?.engine) {
    toast.add({
      title: 'Result not available.',
      description: 'No optimization result found for this configuration.',
      icon: 'i-lucide-circle-alert',
      color: 'warning',
    })
    return
  }

  const savedConfigId = (entity as { id?: unknown })?.id
  const engine = String(darwin_result.engine)
  const base = engine === '5'
    ? useDarwin5ShareLink(darwin_result.darwin_state, [], optimization_id)
    : engine === '4'
      ? useDarwin4ShareLink(darwin_result.darwin_state, [], optimization_id)
      : `/darwin-latest?engine=${engine}&optimization_id=${optimization_id}`

  window.open(`${base}&saved_configuration_id=${savedConfigId}`, '_blank')
}

type ModalType = 'edit' | 'delete'
const activeItem = ref<object | null>(null)
const activeModal = ref<ModalType | null>(null)

const openModal = (type: ModalType, entity: object) => {
  activeItem.value = entity
  activeModal.value = type
}

const isEditOpen = computed({
  get: () => activeModal.value === 'edit',
  set: (val) => { if (!val) activeModal.value = null },
})

const isDeleteOpen = computed({
  get: () => activeModal.value === 'delete',
  set: (val) => { if (!val) activeModal.value = null },
})

const isDeleting = ref(false)

const onDeleteConfirm = async (close: () => void) => {
  isDeleting.value = true
  const { error } = await useDelete(`/darwin-saved-configurations/${activeItem.value?.id}`)
  isDeleting.value = false

  if (error) {
    toast.add({ title: 'Error', description: 'Failed to delete configuration.', color: 'error' })
    return
  }

  toast.add({ title: 'Deleted', description: 'Configuration deleted.', color: 'success' })
  await refresh()
  close()
}

const D5_RISK_LEVELS = ['conservative', 'moderate', 'growth', 'aggressive', 'very-aggressive']

const getMetricValues = (darwinResult: object, key: string): number[] => {
  const engine = String(darwinResult?.engine)
  const metrics = darwinResult?.portfolio_metrics
  if (!metrics) return []

  if (engine === '4') {
    const v = Number.parseFloat(metrics[key])
    return Number.isNaN(v) ? [] : [v]
  }

  if (engine === '5') {
    return D5_RISK_LEVELS
      .map(level => Number.parseFloat(metrics[level]?.[key]))
      .filter(v => !Number.isNaN(v))
  }

  return []
}

const METRIC_CONFIGS = [
  { key: 'cagr', label: 'CAGR', maxScale: 25, isPercentage: true, multiplier: 100, barColor: 'bg-teal-500' },
  { key: 'sharpe_ratio', label: 'Sharpe', maxScale: 3, barColor: 'bg-indigo-400' },
  { key: 'max_draw_down', label: 'Max DD', maxScale: 50, isPercentage: true, multiplier: 100, barColor: 'bg-rose-400' },
  // { key: 'standard_deviation', label: 'Std Dev', maxScale: 30, isPercentage: true, multiplier: 100, barColor: 'bg-orange-400' },
  // { key: 'mar_ratio', label: 'MAR', maxScale: 3, barColor: 'bg-teal-400' },
  { key: 'recovery_months', label: 'Recovery Months', maxScale: 72, barColor: 'bg-amber-400' },
]

const multiViewTable = useTemplateRef('multiViewTable')

const metricRanges = computed(() => {
  const rows = (multiViewTable.value?.tableRows ?? []) as object[]
  return Object.fromEntries(
    METRIC_CONFIGS.map(({ key }) => {
      const all = rows.flatMap((row: object) => getMetricValues(row?.original?.latest_optimization?.darwin_result, key))
      return [key, all.length
        ? { min: Math.min(...all), max: Math.max(...all) }
        : { min: undefined, max: undefined }]
    }),
  )
})

const MetricCell = defineComponent({
  props: {
    darwinResult: Object,
    metricKey: { type: String, required: true as const },
    maxScale: { type: Number, required: true as const },
    isPercentage: Boolean,
    multiplier: Number,
    barColor: String,
  },
  setup(props) {
    const values = computed(() => getMetricValues(props.darwinResult, props.metricKey))
    const range = computed(() => {
      const r = metricRanges.value as Record<string, { min: number | undefined, max: number | undefined }>
      return r[props.metricKey] ?? { min: undefined, max: undefined }
    })
    return () => values.value.length
      ? h(MetricRangeBar, {
          values: values.value,
          maxScale: props.maxScale,
          trackMin: range.value.min,
          trackMax: range.value.max,
          isPercentage: props.isPercentage ?? false,
          multiplier: props.multiplier,
          barColor: props.barColor,
        })
      : '-'
  },
})

const sorting = ref([{ id: 'execution_date', desc: true }])

const columnPinning = ref({ left: ['name'], right: ['actions'] })

const sortingComponent = ({ column }: object, label: string) => {
  const isSorted = column.getIsSorted()
  return h('div', { class: 'flex items-center text-nowrap' }, [
    h(UButton, {
      color: 'neutral',
      variant: 'ghost',
      size: 'xs',
      icon: isSorted === 'asc'
        ? 'i-lucide-arrow-up-narrow-wide'
        : isSorted === 'desc'
          ? 'i-lucide-arrow-down-wide-narrow'
          : 'i-lucide-arrow-up-down',
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
    }),
    label,
  ])
}

const columns: TableColumn<T>[] = [
  {
    accessorKey: 'name',
    header: (h: object) => sortingComponent(h, 'Name'),
    cell: ({ row }) => h('div', { class: 'text-wrap lg:text-nowrap line-clamp-2' }, row.getValue('name')),
  },
  {
    accessorKey: 'latest_optimization.darwin_result.engine',
    header: 'Engine',
    cell: ({ row }) => {
      const engine = row.original?.latest_optimization?.darwin_result?.engine
      return engine ? `Darwin ${engine}` : '-'
    },
  },
  ...METRIC_CONFIGS.map(({ key, label, maxScale, isPercentage, multiplier, barColor }) => ({
    accessorKey: `latest_optimization.darwin_result.portfolio_metrics.${key}`,
    header: (hd: object) => sortingComponent(hd, label),
    cell: ({ row }) => h(MetricCell, { darwinResult: row.original?.latest_optimization?.darwin_result, metricKey: key, maxScale, isPercentage, multiplier, barColor }),
  })),
  {
    id: 'execution_date',
    accessorKey: 'latest_optimization.darwin_result.execution_date',
    header: 'Execution Date',
    cell: ({ row }) => row.original?.latest_optimization?.darwin_result?.execution_date || '-',
  },
  {
    id: 'actions',
    header: '',
    cell: ({ row }) => h(UDropdownMenu, {
      items: [
        [{ label: 'Edit', icon: 'i-lucide-pencil', onSelect: () => openModal('edit', row.original) }],
        [{ label: 'Delete', icon: 'i-lucide-trash-2', color: 'error' as const, onSelect: () => openModal('delete', row.original) }],
      ],
    }, {
      default: () => h(UButton, {
        variant: 'ghost',
        icon: 'i-lucide-ellipsis-vertical',
        color: 'neutral',
        size: 'xs',
        onClick: (e: Event) => e.stopPropagation(),
      }),
    }),
  },
]
</script>

<template>
  <MultiViewTable
    ref="multiViewTable"
    v-model:sorting="sorting"
    :data="data ?? []"
    :columns="columns"
    :column-pinning="columnPinning"
    :loading="pending"
    :disable-selection="true"
    @select="onSelect"
  >
    <template #primary-actions>
      <div class="text-sm space-y-2">
        <p>
          The portfolios shown here are your saved Darwin configurations, built using model-driven allocations derived from back-tested data. They are hypothetical and do not reflect live trading or actual performance.
        </p>
        <p>
          <strong>The metrics displayed represent the results at the time each portfolio was saved. They are not automatically updated for market movements since then.</strong> To see the latest data and allocations, open a portfolio and run a fresh optimization.
        </p>
        <p>
          Saved portfolios remain unchanged unless you re-optimize them. If you return later, your configurations will still be here—but market conditions and underlying data may have shifted in the meantime.
        </p>
      </div>
    </template>

    <template #card-header="{ row }">
      <div class="flex items-start justify-between gap-2 w-full">
        <strong class="line-clamp-2 text-sm leading-snug">{{ row.original?.name }}</strong>
        <UBadge
          v-if="row.original?.latest_optimization?.darwin_result?.engine"
          variant="subtle"
          color="primary"
          size="xs"
          class="shrink-0 mt-0.5"
        >
          Darwin {{ row.original?.latest_optimization?.darwin_result?.engine }}
        </UBadge>
        <UBadge
          v-else
          variant="subtle"
          color="neutral"
          size="xs"
          class="shrink-0 mt-0.5"
        >
          No result
        </UBadge>
      </div>
    </template>

    <template #card-body="{ row }">
      <!-- Performance metrics -->
      <div class="space-y-1.5">
        <p class="text-[10px] font-semibold uppercase tracking-widest text-gray-400 dark:text-gray-500">
          Performance
        </p>

        <template v-if="getMetricValues(row.original?.latest_optimization?.darwin_result, 'cagr').length">
          <div
            v-for="m in METRIC_CONFIGS"
            :key="m.key"
            class="flex items-center gap-2"
          >
            <span class="w-12 shrink-0 text-xs text-gray-500 dark:text-gray-400">{{ m.label }}</span>
            <MetricCell
              :darwin-result="row.original?.latest_optimization?.darwin_result"
              :metric-key="m.key"
              :max-scale="m.maxScale"
              :is-percentage="m.isPercentage"
              :multiplier="m.multiplier"
              :bar-color="m.barColor"
              class="flex-1"
            />
          </div>
        </template>
        <p
          v-else
          class="text-xs italic text-gray-400"
        >
          No metrics available
        </p>
      </div>

      <!-- Dates -->
      <div class="grid grid-cols-2 gap-3 border-t border-gray-100 pt-3 dark:border-gray-800">
        <div>
          <p class="text-[10px] font-semibold uppercase tracking-widest text-gray-400 dark:text-gray-500">
            Executed
          </p>
          <p class="mt-0.5 text-xs font-medium text-gray-600 dark:text-gray-300">
            {{ row.original?.latest_optimization?.darwin_result?.execution_date || '—' }}
          </p>
        </div>
        <div>
          <p class="text-[10px] font-semibold uppercase tracking-widest text-gray-400 dark:text-gray-500">
            Created
          </p>
          <p class="mt-0.5 text-xs font-medium text-gray-600 dark:text-gray-300">
            {{ row.original?.created_at || '—' }}
          </p>
        </div>
      </div>
    </template>
  </MultiViewTable>

  <SaveConfigurationModal
    v-model="isEditOpen"
    :config-id="activeItem?.id"
    :initial-name="activeItem?.name"
    @saved="refresh"
  />

  <VueModal
    v-model="isDeleteOpen"
    title="Delete Configuration"
    :button-text="{ confirm: 'Delete' }"
    action="destructive"
    :processing="isDeleting"
    @confirm="onDeleteConfirm"
  >
    <p class="mt-4 text-sm">
      Are you sure you want to delete <strong>{{ activeItem?.name }}</strong>? This action cannot be undone.
    </p>
  </VueModal>
</template>
