<script setup lang="ts">
import { DarwinPortfolioBundleCompareModal, ViewDarwinPortfolioDetailModal } from '#components'

const props = withDefaults(defineProps<{
  downloadFileUrl: string
  loading?: boolean
}>(), {
  loading: false,
})

const darwinPortfolios = defineModel('entities', { type: Array, required: true })
const UButton = resolveComponent('UButton')
const overlay = useOverlay()
const toast = useToast()

const isOptimizing = ref(false)
const isReportDownloading = ref(false)
const selectedItems = ref([])

const columnPinning = ref({
  left: ['select', 'name'],
  right: [],
})

const viewDarwinPortfolioDetailModal = overlay.create(ViewDarwinPortfolioDetailModal)
const darwinPortfolioBundleCompareModal = overlay.create(DarwinPortfolioBundleCompareModal)

const sortingComponent = ({ column }: object, label: string, style: string = '') => {
  const isSorted = column.getIsSorted()

  const sortButton = h(UButton, {
    color: 'neutral',
    variant: 'ghost',
    size: 'xs',
    icon: isSorted
      ? isSorted === 'asc'
        ? 'i-lucide-arrow-up-narrow-wide'
        : 'i-lucide-arrow-down-wide-narrow'
      : 'i-lucide-arrow-up-down',
    onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
  })
  return h('div', { class: 'flex items-center text-nowrap ' + style }, [sortButton, label])
}

const sorting = ref([
  {
    id: 'metrics_sharpe_ratio',
    desc: true,
  },
])

const performanceFormat = (performance: string | number, isPercentage: boolean = false, round: number = 2, multiplier: number = 1): string => {
  performance = Number.parseFloat(String(performance))
  if (Number.isNaN(performance)) {
    return '-'
  }
  performance = performance * multiplier
  performance = performance.toFixed(round)
  return isPercentage ? performance + '%' : performance
}

const columns: TableColumn<T>[] = [
  useSelectColumn(),
  {
    accessorKey: 'name',
    header: (headerData: object) => sortingComponent(headerData, 'Name'),
    cell: ({ row }) => {
      return h('div', { class: 'text-wrap lg:text-nowrap line-clamp-2' }, row.getValue('name'))
    },
  },
  {
    accessorKey: 'metrics.cagr',
    header: (headerData: object) => sortingComponent(headerData, 'CAGR', 'text-right justify-end'),
    cell: ({ row }) => {
      const cagr = Number.parseFloat(row?.original?.metrics?.cagr)
      return h('div', { class: 'text-right font-medium' }, performanceFormat(cagr, true, 2, 100))
    },
  },
  {
    accessorKey: 'metrics.standard_deviation',
    header: (headerData: object) => sortingComponent(headerData, 'Std. Deviation', 'text-right justify-end'),
    cell: ({ row }) => {
      const standardDeviation = Number.parseFloat(row?.original?.metrics?.standard_deviation)
      return h('div', { class: 'text-right font-medium' }, performanceFormat(standardDeviation, true, 2, 100))
    },
  },
  {
    accessorKey: 'metrics.max_draw_down',
    header: (headerData: object) => sortingComponent(headerData, 'Max DrawDown', 'text-right justify-end'),
    cell: ({ row }) => {
      const maxDrawDown = Number.parseFloat(row?.original?.metrics?.max_draw_down)
      return h('div', { class: 'text-right font-medium' }, performanceFormat(maxDrawDown, true, 2, 100))
    },
  },
  {
    accessorKey: 'metrics.sharpe_ratio',
    header: (headerData: object) => sortingComponent(headerData, 'Sharpe Ratio', 'text-right justify-end'),
    cell: ({ row }) => {
      const sharpeRatio = Number.parseFloat(row?.original?.metrics?.sharpe_ratio)
      return h('div', { class: 'text-right font-medium' }, performanceFormat(sharpeRatio))
    },
  },
  {
    accessorKey: 'metrics.mar_ratio',
    header: (headerData: object) => sortingComponent(headerData, 'MAR Ratio', 'text-right justify-end'),
    cell: ({ row }) => {
      const marRatio = Number.parseFloat(row?.original?.metrics?.mar_ratio)
      return h('div', { class: 'text-right font-medium' }, performanceFormat(marRatio))
    },
  },
  {
    accessorKey: 'metrics.recovery_months',
    header: (headerData: object) => sortingComponent(headerData, 'Recovery Months', 'text-right justify-end'),
    cell: ({ row }) => {
      const recoveryMonths = Number.parseFloat(row?.original?.metrics?.recovery_months)
      return h('div', { class: 'text-right font-medium' }, performanceFormat(recoveryMonths, false, 0))
    },
  },
  {
    accessorKey: 'darwin_result.execution_date',
    header: 'Last Execution Date',
    cell: ({ row }) => {
      const darwinResult = row?.original?.darwin_result
      return darwinResult?.execution_date || '-'
    },
  },
  {
    accessorKey: 'status',
    header: 'Status',
    cell: ({ row }) => {
      const status = row?.original?.status
      const _color = status === 'optimized' ? 'text-green-600' : 'text-red-500'
      return h('div', { class: `capitalize font-medium ${status ? _color : ''}` }, status || '-')
    },
  },
]

const downloadFile = (filename: string, fileContent: Blob) => {
  const downloadURL = window.URL.createObjectURL(fileContent)

  const link = document.createElement('a')
  link.style.display = 'none'
  link.href = downloadURL
  link.download = filename
  link.click()
  link.remove()

  window.URL.revokeObjectURL(downloadURL)
}

const onDownloadReport = async (entities: object[], reportType: string, realTime: boolean = false) => {
  isReportDownloading.value = true
  toast.add({ title: 'Generating Report', description: 'Please wait while we prepare the allocation report.', color: 'info' })
  let filename: string | undefined = 'player-subscriptions-allocations'
  const { error, data } = await usePost(props.downloadFileUrl, {
    players: entities,
    format: 'csv',
    real_time: realTime,
    report_type: reportType,
    debug: false,
  }, {
    onResponse: (event) => {
      const response: Response = event.response
      const contentDisposition: string | null = response.headers.get('content-disposition')
      if (contentDisposition) {
        const _contentDisposition: string[] = contentDisposition.split(';')

        if (_contentDisposition.length > 0) {
          filename = _contentDisposition[1]?.split('filename=')[1]?.replaceAll('"', '')
        }
      }
    },
  })
  isReportDownloading.value = false

  if (error) {
    toast.add({ title: 'Error', description: 'Failed to download', color: 'error' })
    return
  }

  if (data?.constructor == Blob) {
    downloadFile(filename, data)
  }

  if (data?.constructor == String) {
    const blob = new Blob([data], { type: 'text/csv' })
    downloadFile(filename, blob)
  }
}

const openBundleDetailModal = (entity: object) => {
  if (entity?.optimization_id == null || entity?.darwin_result == null) {
    toast.add({
      title: 'Darwin result not available.',
      description: `To view the Darwin portfolio result, please click on the 'Optimize' button first.`,
      icon: 'i-lucide-circle-alert',
      color: 'warning',
    })

    return
  }

  viewDarwinPortfolioDetailModal.open({
    entity,
  })

  // window.open(`/darwin-latest?engine=${entity?.darwin_result?.engine}&optimization_id=${entity?.optimization_id}`, '_blank')
}

const onCompare = () => {
  darwinPortfolioBundleCompareModal.open({
    entities: selectedItems.value,
  })
}

const onDownload = (reportType: string) => {
  const entities = selectedItems.value.map((entity: object) => ({
    player_id: entity.entity_id,
    player_type: entity.entity_type,
  }))
  onDownloadReport(entities, reportType, true)
}

const downloadOptions = ref([
  {
    label: 'Current Allocations - Tier 2',
    onSelect: () => onDownload('level-2'),
  },
  {
    label: 'Current Allocations - Tier 1',
    onSelect: () => onDownload('level-0'),
  },
  {
    label: 'Current Allocations - Multi Tier',
    onSelect: () => onDownload('complete'),
  },
])

const optimizeDarwinPortfolio = async (id: number, type: string, params: object = {}): Promise<{ data, error }> => {
  return await usePost('/optimize-entity', {
    entity_id: id,
    entity_type: type,
    ...params,
  }, {
    key: `${id}_${type}`,
  })
}

const onOptimize = async () => {
  isOptimizing.value = true
  try {
    const promises = selectedItems.value.map((darwinPortfolio: object, _index: number) => {
      const entity: object = darwinPortfolio
      return optimizeDarwinPortfolio(entity?.entity_id, entity?.entity_type)
    })

    const responses = await Promise.all(promises)

    const updatedPortfolios = [...(darwinPortfolios.value as Record<string, unknown>[])]

    responses.forEach((response, index) => {
      const { data, error } = response

      const selectedItem = selectedItems.value[index] as unknown as Record<string, unknown>
      const entityIndex = updatedPortfolios.findIndex((darwinPortfolio: Record<string, unknown>) => darwinPortfolio.id === selectedItem?.id)
      if (entityIndex === -1) return

      const entity = updatedPortfolios[entityIndex]
      const optimizationID = data?.data?.optimization_id

      if (error) {
        toast.add({
          title: `Optimization failed`,
          description: `Failed to optimize "${entity?.name}" Darwin portfolio`,
          icon: 'i-lucide-cloud-alert',
          color: 'error',
        })
        updatedPortfolios[entityIndex] = { ...entity, status: 'failed' }
        return
      }

      const darwinConfiguration = data?.data?.darwin_state
      const engine = Number(data?.data?.engine)
      const metrics = data?.data?.portfolio_metrics

      let resolvedMetrics = metrics
      if (engine === 5) {
        const riskLevel = darwinConfiguration?.configuration?.risk_level_for_optimization
        resolvedMetrics = metrics?.[riskLevel]
      }

      updatedPortfolios[entityIndex] = {
        ...entity,
        status: optimizationID ? 'optimized' : 'failed',
        darwin_result: data?.data,
        optimization_id: optimizationID,
        metrics: resolvedMetrics,
      }
    })

    darwinPortfolios.value = updatedPortfolios
  }
  finally {
    isOptimizing.value = false
  }
}

const onSendMail = async (entities: object[]) => {
  toast.add({ title: 'Sending Email', description: 'Your registered email ID will receive the allocation data from us.', color: 'info' })
  const { error } = await usePost('/allocations-reports/send-email', { players: entities, real_time: true })

  if (error) {
    toast.add({ title: 'Error', description: 'Failed to send email.', color: 'error' })
    return
  }

  toast.add({ title: 'Email sent', description: 'The allocation data has been sent to your registered email ID.', color: 'success' })
}

const bulkOptions = ref([
  {
    label: 'Send allocations via email',
    onSelect: () => {
      const entities = selectedItems.value.map((entity: object) => ({
        player_id: entity.entity_id,
        player_type: entity.entity_type,
      }))

      onSendMail(entities)
    },
  },
])
</script>

<template>
  <MultiViewTable
    v-model:sorting="sorting"
    v-model:selected-items="selectedItems"
    :data="darwinPortfolios"
    :columns="columns"
    :column-pinning="columnPinning"
    :loading="loading || isOptimizing"
    @select="openBundleDetailModal"
  >
    <template #primary-actions>
      <div class="text-sm space-y-2">
        <p>
          The portfolios and strategies displayed on this page are generated using the Darwin optimizer and are based on model-driven, hypothetical allocations. These results are derived from back-tested data and do not represent actual trading or live performance.
        </p>
        <p>
          <strong>The metrics shown reflect the most recent scheduled optimization run and may not incorporate market movements since that time.</strong> To view updated allocations and results based on current data, please select a strategy and click the Optimize button.
        </p>
        <p>
          Data is refreshed on demand and is not continuously updated or stored. If you leave and return to this page, you will need to manually refresh to retrieve the latest outputs.
        </p>
      </div>

      <div class="flex flex-wrap justify-end gap-2 lg:gap-4 mt-2">
        <UButton
          :disabled="isOptimizing || selectedItems.length <= 0"
          label="Optimize"
          variant="outline"
          icon="i-lucide-cog"
          :loading="isOptimizing"
          @click="onOptimize"
        />
        <UButton
          :disabled="selectedItems.length <= 0"
          label="Compare"
          variant="outline"
          icon="i-lucide-git-compare-arrows"
          @click="onCompare"
        />
        <UTooltip text="Download player allocation report on the excel file.">
          <UDropdownMenu
            :items="downloadOptions"
          >
            <UButton
              :disabled="selectedItems.length <= 0"
              label="Download"
              variant="outline"
              :loading="isReportDownloading"
              icon="i-lucide-download"
            />
          </UDropdownMenu>
        </UTooltip>

        <UDropdownMenu
          :items="bulkOptions"
        >
          <UButton
            :disabled="selectedItems.length <= 0"
            variant="ghost"
            icon="i-lucide-ellipsis-vertical"
          />
        </UDropdownMenu>
      </div>
    </template>

    <template #card-header="{ row }">
      <strong class="line-clamp-1">
        {{ row?.original?.name }}
      </strong>
    </template>

    <template #card-description="{ row }">
      <RichTextRenderer
        v-if="row?.original?.description"
        class="mt-2 text-xs text-slate-500 line-clamp-2"
        :content="row?.original.description"
      />
    </template>

    <template #card-body="{ row }">
      <div class="flex justify-between">
        <span>CAGR</span>
        <span>{{ performanceFormat(row?.original?.metrics?.cagr, true, 2, 100) }}</span>
      </div>
      <div class="flex justify-between">
        <span>Std. Deviation</span>
        <span>{{ performanceFormat(row?.original?.metrics?.standard_deviation, true, 2, 100) }}</span>
      </div>
      <div class="flex justify-between">
        <span>Max DrawDown</span>
        <span>{{ performanceFormat(row?.original?.metrics?.max_draw_down, true, 2, 100) }}</span>
      </div>
      <div class="flex justify-between">
        <span>Sharpe Ratio</span>
        <span>{{ performanceFormat(row?.original?.metrics?.sharpe_ratio) }}</span>
      </div>
      <div class="flex justify-between">
        <span>MAR Ratio</span>
        <span>{{ performanceFormat(row?.original?.metrics?.mar_ratio) }}</span>
      </div>
      <div class="flex justify-between">
        <span>Recovery Months</span>
        <span>{{ performanceFormat(row?.original?.metrics?.recovery_months, false, 0) }}</span>
      </div>
    </template>
  </MultiViewTable>
</template>
