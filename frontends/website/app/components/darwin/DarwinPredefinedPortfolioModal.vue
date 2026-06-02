<script setup lang="ts">
import { UButton } from '#components'
import type { TableColumn, TableRow } from '@nuxt/ui'

interface DarwinPortfolioItem {
  id: number
  version?: number
  label?: string
  engine?: DarwinPortfolioEngine
}

interface DarwinPortfolioMeta {
  is_allocation_accessible: boolean
}

const isOpened = defineModel<boolean>('open')
const emit = defineEmits<{
  loading: [isLoading: boolean]
  close: [isSuccess?: boolean]
  changed: [event: DarwinPortfolioSelectEvent]
  refresh: []
}>()

const toast = useToast()
const { corePlayerTypeOptions } = useDarwin5ParameterOptions()

const expanded = ref({})
const columnPinning = ref({ right: ['expand'] })
const columnPinningPortfolio = ref({ right: ['engine'] })

const options = {
  filters: {
    term: '',
    engines: '4,5',
    player_type: 'ticker',
  },
}

const getPortfolioLabel = (portfolio: DarwinPortfolioItem): string =>
  portfolio.label
    ? `v${portfolio.version} - ${portfolio.label}`
    : `v${portfolio.version}`

const columns: TableColumn<object>[] = [
  { accessorKey: 'entity.name', header: 'Name' },
  { accessorKey: 'entity.core_player_type.name', header: 'Core Player Type' },
  { accessorKey: 'entity.latest_portfolio.engine.name', header: 'Engine' },
  {
    id: 'expand',
    cell: ({ row }) =>
      h(UButton, {
        'color': 'neutral',
        'variant': 'ghost',
        'icon': 'i-lucide-chevron-down',
        'square': true,
        'aria-label': 'Expand',
        'block': true,
        'ui': { leadingIcon: ['transition-transform', row.getIsExpanded() ? 'duration-200 rotate-180' : ''] },
        'onClick': () => row.toggleExpanded(),
      }),
  },
]

const portfolioVersionColumns: TableColumn<object>[] = [
  {
    accessorKey: 'label',
    header: 'Version',
    cell: ({ row }) => h('div', { class: 'font-medium' }, getPortfolioLabel(row.original)),
  },
  { accessorKey: 'engine.name', header: 'Engine' },
]

const onClose = (isSuccess: boolean = false) => {
  isOpened.value = false
  expanded.value = {}
  emit('close', isSuccess)
}

const fetchPortfolio = async (portfolio: DarwinPortfolioItem): Promise<{ portfolioData: DarwinPortfolio, portfolioMeta: DarwinPortfolioMeta } | null> => {
  emit('loading', true)
  const { data, error } = await useGet(`/darwin-portfolios/${portfolio.id}`)
  emit('loading', false)

  if (error) {
    toast.add({ title: 'Error', description: 'Failed to load portfolio.', color: 'error' })
    return null
  }

  return { portfolioData: data?.data as DarwinPortfolio, portfolioMeta: data?.meta as DarwinPortfolioMeta }
}

const setPortfolio = async (portfolio: DarwinPortfolioItem) => {
  onClose(true)
  const result = await fetchPortfolio(portfolio)

  if (!result) return

  emit('changed', {
    portfolio: result.portfolioData,
    engine: Number(result.portfolioData.engine?.version),
    allocationAccessibility: Boolean(result.portfolioMeta.is_allocation_accessible),
  })
}

const onSelectPortfolioGroup = async (_e: Event, row: TableRow<object>) => {
  await setPortfolio(row.original?.entity?.latest_portfolio)
}

const onSelectPortfolio = async (_e: Event, row: TableRow<object>) => {
  await setPortfolio(row.original)
}
</script>

<template>
  <VueModal
    v-model="isOpened"
    title="Select Curated Portfolios"
    description="Browse and select from curated portfolio"
    disable-actions
    @close="onClose"
  >
    <AppTable
      ref="entitiesAddTableRef"
      :uri="`/listing-codes/predefined-portfolios/entities`"
      :options="options"
      show-filters
    >
      <template #list-view="{ data, loading, status }">
        <UTable
          ref="entitiesTableRef"
          v-model:expanded="expanded"
          :column-pinning="columnPinning"
          :loading="loading"
          sticky
          :ui="{ base: 'table-auto predefined-portfolios' }"
          :class="{ 'opacity-30': status === 'pending' }"
          :data="data"
          :columns="columns"
          @select="onSelectPortfolioGroup"
        >
          <template #expanded="{ row }">
            <div class="bg-neutral-100/50 -mx-4 p-4">
              <h3 class="font-bold">
                Previous Versions:
              </h3>
              <UTable
                :column-pinning="columnPinningPortfolio"
                :loading="loading"
                sticky
                class="mt-4 shadow-lg rounded"
                :ui="{ base: 'table-auto border-4', thead: 'bg-white' }"
                :class="{ 'opacity-30': status === 'pending' }"
                :data="row.original?.entity?.darwin_portfolios"
                :columns="portfolioVersionColumns"
                @select="onSelectPortfolio"
              />
            </div>
          </template>
        </UTable>
      </template>

      <template #header="{ filters }">
        <SelectField
          v-model="filters.player_type"
          label="Core Player Type"
          :options="corePlayerTypeOptions"
          class="w-48 mb-4"
          size="sm"
          :can-clear="false"
          :can-deselect="false"
        />
      </template>
    </AppTable>
  </VueModal>
</template>

<style>
.predefined-portfolios > tbody > tr td:last-child {
  padding-top: 0;
  padding-bottom: 0;
}
</style>
