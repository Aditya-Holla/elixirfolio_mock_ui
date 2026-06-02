<script setup lang="ts">
import { BundleCompareModal, ViewBundleDetailModal } from '#components'

const props = withDefaults(defineProps<{
  entities: object[]
  downloadFileUrl: string
  loading?: boolean
}>(), {
  loading: false,
})

const UButton = resolveComponent('UButton')
const overlay = useOverlay()
const toast = useToast()

const columnPinning = ref({
  left: ['select', 'name'],
  right: [],
})
const isReportDownloading = ref(false)
const selectedItems = ref([])

const viewBundleDetailModal = overlay.create(ViewBundleDetailModal)
const bundleCompareModal = overlay.create(BundleCompareModal)

const entityTypes = {
  'signal-account': 'Strategy',
  'portfolio': 'Portfolio',
}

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

const performanceFormat = (performance: string | number, isPercentage: boolean = false, round: number = 2): string => {
  performance = Number.parseFloat(String(performance))
  if (Number.isNaN(performance)) {
    return '-'
  }
  performance = performance.toFixed(round)
  return isPercentage ? performance + '%' : performance
}

const performanceColor = (performance: number): string => {
  if (performance > 0) {
    return 'text-green-600'
  }
  if (performance < 0) {
    return 'text-red-500'
  }
  return ''
}

const sorting = ref([
  {
    id: 'metrics_sharpe_ratio',
    desc: true,
  },
])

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
    accessorKey: 'entity_type',
    header: (headerData: object) => sortingComponent(headerData, 'Type'),
    cell: ({ row }) => {
      return entityTypes[row.getValue('entity_type')]
    },
  },
  {
    accessorKey: 'metrics.today',
    header: (headerData: object) => sortingComponent(headerData, 'Today', 'text-right justify-end'),
    cell: ({ row }) => {
      const today = Number.parseFloat(row?.original?.metrics?.today)
      return h('div', { class: `text-right font-medium ${performanceColor(today)}`, color: 'red' }, performanceFormat(today, true))
    },
  },
  {
    accessorKey: 'metrics.week_to_date',
    header: (headerData: object) => sortingComponent(headerData, 'WTD', 'text-right justify-end'),
    cell: ({ row }) => {
      const WTD = Number.parseFloat(row?.original?.metrics?.week_to_date)
      return h('div', { class: `text-right font-medium ${performanceColor(WTD)}` }, performanceFormat(WTD, true))
    },
  },
  {
    accessorKey: 'metrics.month_to_date',
    header: (headerData: object) => sortingComponent(headerData, 'MTD', 'text-right justify-end'),
    cell: ({ row }) => {
      const MTD = Number.parseFloat(row?.original?.metrics?.month_to_date)
      return h('div', { class: `text-right font-medium ${performanceColor(MTD)}` }, performanceFormat(MTD, true))
    },
  },
  {
    accessorKey: 'metrics.year_to_date',
    header: (headerData: object) => sortingComponent(headerData, 'YTD', 'text-right justify-end'),
    cell: ({ row }) => {
      const YTD = Number.parseFloat(row?.original?.metrics?.year_to_date)
      return h('div', { class: `text-right font-medium ${performanceColor(YTD)}` }, performanceFormat(YTD, true))
    },
  },
  {
    accessorKey: 'metrics.cagr',
    header: (headerData: object) => sortingComponent(headerData, 'CAGR', 'text-right justify-end'),
    cell: ({ row }) => {
      const cagr = Number.parseFloat(row?.original?.metrics?.cagr)
      return h('div', { class: 'text-right font-medium' }, performanceFormat(cagr, true))
    },
  },
  {
    accessorKey: 'metrics.standard_deviation',
    header: (headerData: object) => sortingComponent(headerData, 'Std. Deviation', 'text-right justify-end'),
    cell: ({ row }) => {
      const standardDeviation = Number.parseFloat(row?.original?.metrics?.standard_deviation)
      return h('div', { class: 'text-right font-medium' }, performanceFormat(standardDeviation, true))
    },
  },
  {
    accessorKey: 'metrics.max_draw_down',
    header: (headerData: object) => sortingComponent(headerData, 'Max DrawDown', 'text-right justify-end'),
    cell: ({ row }) => {
      const maxDrawDown = Number.parseFloat(row?.original?.metrics?.max_draw_down)
      return h('div', { class: 'text-right font-medium' }, performanceFormat(maxDrawDown, true))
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
]

const openBundleDetailModal = (entity: object) => {
  viewBundleDetailModal.open({
    entity,
  })
}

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

const onCompare = () => {
  const indicators = selectedItems.value.map((entity: object) => ({
    id: entity.entity_id,
    type: entity.entity_type,
    name: entity.name,
  }))
  bundleCompareModal.open({
    indicators,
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
    label: 'Current Allocations - Multi Tier',
    onSelect: () => onDownload('complete'),
  },
])

const onOpen = (selectedEntity: object) => {
  const links = {
    'portfolio': `/portfolios/${selectedEntity?.entity_id}`,
    'signal-account': `/strategies/${selectedEntity?.entity_id}`,
  }

  window.open(links[selectedEntity?.entity_type], '_blank')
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
    :data="entities"
    :columns="columns"
    :column-pinning="columnPinning"
    :loading="loading"
    @select="onOpen"
  >
    <template #primary-actions>
      <div class="flex flex-wrap justify-end gap-2 lg:gap-4">
        <UButton
          :disabled="selectedItems.length <= 0"
          label="Compare"
          variant="outline"
          icon="i-lucide-git-compare-arrows"
          @click="onCompare"
        />
        <UTooltip text="Download player allocation report on the csv file.">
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
        <span>{{ performanceFormat(row?.original?.metrics?.cagr, true) }}</span>
      </div>
      <div class="flex justify-between">
        <span>Std. Deviation</span>
        <span>{{ performanceFormat(row?.original?.metrics?.standard_deviation, true) }}</span>
      </div>
      <div class="flex justify-between">
        <span>Max DrawDown</span>
        <span>{{ performanceFormat(row?.original?.metrics?.max_draw_down, true) }}</span>
      </div>
      <div class="flex justify-between">
        <span>Sharpe Ratio</span>
        <span>{{ performanceFormat(row?.original?.metrics?.sharpe_ratio) }}</span>
      </div>
      <div class="flex justify-between">
        <span>MAR Ratio</span>
        <span>{{ performanceFormat(row?.original?.metrics?.mar_ratio) }}</span>
      </div>
    </template>
  </MultiViewTable>
</template>
