<template>
  <MultiViewTable
    v-model:sorting="sorting"
    v-model:view-type="viewType"

    :data="portfolios"
    :columns="columns"
    :column-pinning="columnPinning"
    :loading="pending"
    :disable-search="disableSearch"
    :disable-pagination="disablePagination"
    :disable-view-switching="disableViewSwitching"
    :disable-selection="!enableSelection"
    :title="title"
    @select="$emit('select', $event)"
  >
    <template #primary-actions>
      <slot
        name="primary-actions"
      />
    </template>
    <template #description>
      <ExpandableTextView
        v-if="$slots.description"
        is-collapse-only-mobile-view
        class="mt-4 space-y-4 md:mt-8"
      >
        <slot name="description" />
      </ExpandableTextView>
    </template>

    <template #card-header="{ row }">
      <strong class="line-clamp-1">
        {{ defaultNameTransformer(row) }}
      </strong>
    </template>

    <template #card-description="{ row }">
      <RichTextRenderer
        v-if="row?.original?.description"
        class="mt-2 text-xs text-slate-500 line-clamp-2 wrap-anywhere"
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

<script setup lang="ts">
const props = withDefaults(defineProps<{
  partnerType?: string
  listingId?: string | number
  listingCode?: string
  tickerList?: boolean
  title?: string
  params?: object
  disableSearch?: boolean
  disablePagination?: boolean
  disableViewSwitching?: boolean
  enableSelection?: boolean
  nameTransformer?: (portfolio: object) => string
}>(), {
  tickerList: false,
  disableViewSwitching: false,
  disableSearch: false,
  disablePagination: false,
})

const UButton = resolveComponent('UButton')
defineEmits(['select'])
const viewType = defineModel('viewType', { type: String })
const sorting = defineModel('sorting', { type: Array })

const runtimeConfig = useRuntimeConfig()
const { isLessThenExtraLarge } = useScreenBreakPoints()

const MTE_BASE_URL = runtimeConfig.public.MTE_BASE_URL
const MTE_TOKEN = runtimeConfig.public.MTE_TOKEN

const columnPinning = ref({
  left: ['select', 'name'],
  right: [],
})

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

const defaultNameTransformer = (row: object) => {
  const symbol = row?.original?.symbol
  const name = row.getValue('name')

  if (props.nameTransformer) {
    return props.nameTransformer(row?.original)
  }

  if (symbol) {
    return `${symbol} - ${name}`
  }

  return name
}

const columns = computed(() => [
  ...(!props.enableSelection ? [] : [useSelectColumn()]),
  {
    accessorKey: 'name',
    header: (headerData: object) => sortingComponent(headerData, 'Name'),
    cell: ({ row }) => {
      const symbol = row?.original?.symbol

      if (props.nameTransformer) {
        return h('div', { class: 'text-wrap lg:text-nowrap line-clamp-2' }, props.nameTransformer(row?.original))
      }

      if (symbol && isLessThenExtraLarge.value) {
        return h('div', { class: '' },
          h('span', { class: '' },
            [symbol, h('span', { class: 'text-wrap text-[10px] line-clamp-2' }, row.getValue('name'))],
          ),
        )
      }

      return h('div', { class: 'text-wrap lg:text-nowrap line-clamp-2' }, defaultNameTransformer(row))
    },
    meta: {
      class: {
        th: 'lg:max-w-[350px] lg:min-w-[350px]',
        td: 'lg:max-w-[350px] lg:min-w-[350px]',
      },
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
])

const getURL = (): string => {
  if (props.tickerList) {
    return `${MTE_BASE_URL}/tickers`
  }
  if (props.listingId) {
    return `${MTE_BASE_URL}/listings/${props.listingId}/entries`
  }
  if (props.listingCode) {
    return `/listing-codes/${props.listingCode}/entities`
  }

  return `${MTE_BASE_URL}/partner-portfolios`
}

const headers = computed(() => {
  const _headers = {}
  if (!props.listingCode || !props.listingId) {
    _headers['Authorization'] = `Bearer ${MTE_TOKEN}`
  }
  return _headers
})

const _params = computed(() => {
  const defaultParams = {
    per_page: 1000,
    ...props.params,
  }

  if (props.partnerType) {
    defaultParams['partner'] = props.partnerType
  }

  if (props.listingId || props.listingCode) {
    defaultParams['include'] = 'entity'
  }

  return defaultParams
})

const symbols = ['DIA', 'SPY', 'QQQ', 'IWM', 'GLD', 'BTC', 'TLT', 'VIX']

const filters = computed(() => {
  const defaultFilters = {
    term: null,
  }

  if (props.tickerList) {
    defaultFilters['symbols'] = symbols
  }

  return defaultFilters
})

const { data: _data, pending } = useResourceCollection(getURL(), {
  params: {
    ..._params.value,
  },
  filters: {
    ...filters.value,
  },
  fetchOptions: { headers: headers.value },
})

const data = computed(() => _data.value?.data ?? [])

const portfolios = computed(() => {
  if (props.tickerList) {
    const _tickers: object[] = []

    symbols.forEach((symbol: string) => {
      const matchedTicker = data.value?.find(
        ticker => ticker?.symbol == symbol,
      )

      if (matchedTicker) {
        const metrics = usePerformance(matchedTicker?.price?.latest, matchedTicker?.performance)

        matchedTicker['metrics'] = {
          ...matchedTicker?.metrics,
          today: metrics.today.value,
          week_to_date: metrics.week_to_date.value,
          month_to_date: metrics.month_to_date.value,
          year_to_date: metrics.year_to_date.value,
        }

        _tickers.push(matchedTicker)
      }
    })
    return _tickers
  }

  if (props.partnerType) {
    return data.value?.map((i: object) => {
      const metrics = usePerformanceMetrics(
        parseFloat(i?.current_net_liquidation),
        i?.metrics,
      )
      return {
        ...i,
        metrics: {
          ...i?.metrics,
          today: metrics.today.value,
          week_to_date: metrics.week_to_date.value,
          month_to_date: metrics.month_to_date.value,
          year_to_date: metrics.year_to_date.value,
        },
      }
    })
  }

  return data.value.map((i: object) => {
    const current_net_liquidation = i.entity?.current_net_liquidation || i.entity?.net_liquidation
    const metrics = usePerformanceMetrics(
      parseFloat(current_net_liquidation),
      i,
    )

    return {
      ...i,
      id: i.entity.id,
      name: i.entity.name,
      description: i.entity.description,
      current_net_liquidation,
      net_liquidation: i.entity.net_liquidation,
      metrics: {
        cagr: parseFloat(i.cagr),
        standard_deviation: parseFloat(i.standard_deviation),
        max_draw_down: parseFloat(i.max_draw_down),
        sharpe_ratio: parseFloat(i.sharpe_ratio),
        mar_ratio: parseFloat(i.mar_ratio),
        today: metrics.today.value,
        week_to_date: metrics.week_to_date.value,
        month_to_date: metrics.month_to_date.value,
        year_to_date: metrics.year_to_date.value,
      },
    }
  })
})
</script>
