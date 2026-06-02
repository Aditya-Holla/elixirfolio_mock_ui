<template>
  <div class="mt-4">
    <h2 class="text-base font-bold lg:text-lg">
      Performance Chart and Draw-down %
    </h2>
    <div class="mt-4 flex justify-between">
      <UButton
        v-if="allowAddIndicator"
        :disabled="indicators.length >= maxLimit"
        variant="outline"
        size="xs"
        icon="i-lucide-plus"
        label="Add Indicator"
        @click="showAddIndicatorModal = !showAddIndicatorModal"
      />
      <div v-else />
      <div class="flex space-x-8">
        <GroupFieldSelector
          v-model="selectedPeriodLabel"
          :options="periodOptions"
          option-value="label"
          class="hidden lg:flex"
        >
          <DateSelector
            :active="dateFilterSelected"
            @toggle="onDateFilterSelect"
            @date-range="onDateRangeSelect"
          />
        </GroupFieldSelector>

        <GroupFieldSelector
          v-show="!props.hidePeriodTypeSelector"
          v-model="selectedPeriodType"
          :options="periodTypes"
          option-value="type"
        />
        <slot name="additional" />
      </div>
    </div>

    <GroupFieldSelector
      v-model="selectedPeriodLabel"
      :options="periodOptions"
      option-value="label"
      class="mt-4 inline-flex lg:hidden"
    >
      <DateSelector
        :active="dateFilterSelected"
        @toggle="onDateFilterSelect"
        @date-range="onDateRangeSelect"
      />
    </GroupFieldSelector>

    <div class="relative mt-8">
      <div :class="{ 'blur-xs': loading }">
        <IndicatorSection
          :indicators="indicators"
          :fixed-count="highlightEntity ? 2 : 1"
          @remove="onRemoveIndicator($event)"
        />

        <PlotlyChart
          :data="allTraces"
          :layout="combinedLayout"
          :config="CHART_CONFIG"
          class="mt-4"
        />
      </div>

      <UIcon
        v-if="loading"
        name="i-lucide-loader-circle"
        class="animate-spin absolute left-1/2 top-1/2 text-5xl text-blue-500"
      />
    </div>

    <AddIndicatorModel
      v-model="showAddIndicatorModal"
      :max-limit="maxLimit - indicators.length"
      :chart-period="periodType"
      @add="addIndicator"
      @close="showAddIndicatorModal=false"
    />
  </div>
</template>

<script setup lang="ts">
import AddIndicatorModel from '~/components/chart/indicator/AddIndicatorModel.vue'
import DateSelector from '~/components/app/ui/chart/DateSelector.vue'
import { PeriodTypeCode } from '~/enums/PeriodTypeCode'
import IndicatorSection from '~/components/chart/indicator/IndicatorSection.vue'

// — Props / Emits / Model —

const props = withDefaults(defineProps<{
  highlightEntity?: PerformanceChartEntity
  entities?: PerformanceChartEntity[]
  hidePeriodTypeSelector?: boolean
  defaultPeriodType?: string
  defaultPeriod?: number | null
  defaultStartDate?: string | null
  allowAddIndicator?: boolean
  exchange?: 'usa' | 'india'
}>(), {
  hidePeriodTypeSelector: false,
  defaultPeriodType: PeriodTypeCode.MONTHLY,
  defaultPeriod: null,
  defaultStartDate: null,
  allowAddIndicator: false,
  exchange: 'usa',
})

const emit = defineEmits(['update:indicators', 'periodChanged', 'periodTypeChanged'])

const loading = defineModel('loading', { type: Boolean, default: true })

// — Composables —

const { COLOR_PALETTE } = useChart()
const { isLessThenLarge } = useScreenBreakPoints()
const route = useRoute()
const MTE_BASE_URL = useRuntimeConfig().public.MTE_BASE_URL
const toast = useToast()

// — Constants —

const DAILY = PeriodTypeCode.DAILY
const MONTHLY = PeriodTypeCode.MONTHLY

const INDEX_COLOR = '#64748b'

const maxLimit = COLOR_PALETTE.length
const availableColors = ref([...COLOR_PALETTE])

const dailyPeriodOptions = [
  { label: '1M', period: 30 },
  { label: '3M', period: 90 },
  { label: '6M', period: 180 },
  { label: '1Y', period: 365 },
  { label: '3Y', period: 1095 },
  { label: '5Y', period: 1825 },
  { label: 'MAX', period: null },
]

const monthlyPeriodOptions = [
  { label: '1Y', period: 12 },
  { label: '2Y', period: 24 },
  { label: '3Y', period: 36 },
  { label: '5Y', period: 60 },
  { label: 'MAX', period: null },
]

// — Reactive state —

const CHART_CONFIG = { displayModeBar: 'hover' } as const

const showAddIndicatorModal = ref(false)
const periodTypes = [
  { label: 'Daily', type: DAILY },
  { label: 'Monthly', type: MONTHLY },
]
const periodType = ref(props.defaultPeriodType)
const indicators: Ref<Indicator[]> = ref([])
const allTraces = ref([])

// — Computed —

const periodOptions = computed(() => periodType.value === DAILY ? dailyPeriodOptions : monthlyPeriodOptions)

const xBounds = computed(() => {
  // API data is chronologically ordered — first and last element of the first
  // performance trace give us the full range without sorting all points
  const perfTrace = allTraces.value.find(t => !t.xaxis || t.xaxis === 'x')
  const xs = perfTrace?.x as string[] | undefined
  if (!xs?.length) return { min: undefined, max: undefined }
  return { min: xs[0], max: xs[xs.length - 1] }
})

const combinedLayout = computed(() => ({
  height: isLessThenLarge.value ? 420 : 512,
  margin: { t: 10, r: 10, b: isLessThenLarge.value ? 55 : 40, l: isLessThenLarge.value ? 52 : 65 },
  showlegend: false,
  xaxis: {
    showgrid: false,
    showticklabels: false,
    anchor: 'y',
    minallowed: xBounds.value.min,
    maxallowed: xBounds.value.max,
  },
  xaxis2: {
    showgrid: false,
    tickfont: { family: 'Cousine' },
    nticks: isLessThenLarge.value ? 6 : 11,
    tickangle: isLessThenLarge.value ? -45 : 0,
    anchor: 'y2',
    matches: 'x',
    minallowed: xBounds.value.min,
    maxallowed: xBounds.value.max,
  },
  yaxis: {
    domain: [0.34, 1],
    gridcolor: '#e2e8f0',
    griddash: 'dash',
    tickformat: '.2f',
    tickfont: { family: 'Cousine' },
    fixedrange: true,
  },
  yaxis2: {
    domain: [0, 0.30],
    gridcolor: '#e2e8f0',
    griddash: 'dash',
    tickformat: '.2f',
    ticksuffix: '%',
    tickfont: { family: 'Cousine' },
    fixedrange: true,
  },
  paper_bgcolor: 'rgba(0,0,0,0)',
  plot_bgcolor: 'rgba(0,0,0,0)',
}))

// — Period / date filter —

const {
  selectedPeriod,
  dateFilterSelected,
  selectedPeriodLabel,
  onDateFilterSelect,
  onDateRangeSelect,
  getDateRange,
  indicatorFilter,
} = useChartPeriod(periodOptions, {
  defaultPeriod: props.defaultPeriod,
  defaultStartDate: props.defaultStartDate,
  onChange: () => setIndicators(indicators.value),
  onPeriodChange: period => emit('periodChanged', period),
})

const onSelectPeriodType = (type: string) => {
  periodType.value = type
  selectedPeriod.value = { label: 'MAX', period: null }
  dateFilterSelected.value = false
  setIndicators(indicators.value)
  emit('periodTypeChanged', type)
}

const selectedPeriodType = computed({
  get: () => periodType.value,
  set: type => onSelectPeriodType(type),
})

// — Ticker performance cache (24 hr TTL) —

const TICKER_CACHE_TTL = 24 * 60 * 60 * 1000
const TICKER_CACHE_KEY_PREFIX = 'ticker_perf_'
const CACHED_INDEX_TICKERS = new Set(['SPY', 'yahoo:^NSEI']) // cspell:ignore NSEI

const getTickerPeriodCache = (id: string | number, period: PeriodTypeCode): PerformanceObject[] | null => {
  const key = `${TICKER_CACHE_KEY_PREFIX}${id}_${period}`
  try {
    const raw = localStorage.getItem(key)
    if (!raw) return null
    const { data, timestamp } = JSON.parse(raw)
    if (Date.now() - timestamp > TICKER_CACHE_TTL) {
      localStorage.removeItem(key)
      return null
    }
    return data
  }
  catch {
    try {
      localStorage.removeItem(key)
    }
    catch {
      // ignore
    }
    return null
  }
}

const setTickerPeriodCache = (id: string | number, period: PeriodTypeCode, data: PerformanceObject[]) => {
  try {
    localStorage.setItem(`${TICKER_CACHE_KEY_PREFIX}${id}_${period}`, JSON.stringify({ data, timestamp: Date.now() }))
  }
  catch {
    // ignore storage quota errors
  }
}

// — Data fetching —

const getPerformances = async (
  id: number | string,
  name: string,
  type: string,
  periodType: string,
) => {
  const isTicker = type === 'ticker'
  const url = isTicker
    ? `${MTE_BASE_URL}/tickers/${id}/performances`
    : `${MTE_BASE_URL}/performances`
  const params = isTicker
    ? { period: periodType }
    : { id, type: type === 'strategy' ? 'signal-account' : type, period: periodType }
  try {
    const { data } = await useGet(url, { params })
    return data?.data
  }
  catch (e) {
    console.log(e)
    toast.add({ title: `Failed to fetch performance data for ${name}.`, color: 'error' })
    return []
  }
}

const setIndicators = (indicators: Indicator[]): void => {
  const { startAt, endAt } = getDateRange(
    indicators.map(i => i.performances[periodType.value as keyof EntityPerformances] ?? []),
  )

  const newTraces = []

  indicators.forEach((indicator, index) => {
    indicator.cagr = null
    indicator.standardDeviation = null
    indicator.peakDrawDown = null
    indicator.sharpeRatio = null
    indicator.marRatio = null

    if ((indicator.performances[periodType.value as keyof EntityPerformances] ?? []).length === 0) {
      return
    }

    const {
      performanceChartData,
      drawdownChartData,
      cagr,
      standardDeviation,
      peakDrawDown,
      sharpeRatio,
      marRatio,
    } = useMetricsCalculations(
      indicatorFilter(
        indicator.performances[periodType.value],
        startAt,
        endAt,
        selectedPeriod.value?.period,
        periodType.value,
      ),
      periodType,
    )

    indicator.cagr = cagr.toFixed(2) + '%'
    indicator.standardDeviation = standardDeviation.toFixed(2) + '%'
    indicator.peakDrawDown = peakDrawDown.toFixed(2) + '%'
    indicator.sharpeRatio = sharpeRatio.toFixed(2)
    indicator.marRatio = marRatio.toFixed(2)

    const lineWidth = index === 1 ? 3 : 2

    newTraces.push({
      type: 'scatter',
      mode: 'lines',
      name: indicator.name,
      x: performanceChartData.value.map(d => d.x),
      y: performanceChartData.value.map(d => d.y),
      line: { color: indicator.color, width: lineWidth },
    })
    newTraces.push({
      type: 'scatter',
      mode: 'lines',
      name: indicator.name,
      x: drawdownChartData.value.map(d => d.x),
      y: drawdownChartData.value.map(d => d.y),
      xaxis: 'x2',
      yaxis: 'y2',
      line: { color: indicator.color, width: lineWidth, dash: 'dot' },
    })
  })

  allTraces.value = newTraces
}

const onAddIndicator = async (
  id: number | string,
  type: string,
  name: string,
  performances: EntityPerformances | null = null,
  color?: string,
) => {
  if (performances === null) {
    const isIndexTicker = CACHED_INDEX_TICKERS.has(String(id))
    const cachedDaily = isIndexTicker ? getTickerPeriodCache(id, DAILY) : null
    const cachedMonthly = isIndexTicker ? getTickerPeriodCache(id, MONTHLY) : null

    const [daily, monthly] = await Promise.all([
      cachedDaily ?? getPerformances(id, name, type, DAILY),
      cachedMonthly ?? getPerformances(id, name, type, MONTHLY),
    ])
    performances = { daily, monthly }

    if (isIndexTicker) {
      if (!cachedDaily) setTickerPeriodCache(id, DAILY, daily)
      if (!cachedMonthly) setTickerPeriodCache(id, MONTHLY, monthly)
    }
  }
  else {
    performances = {
      daily: performances?.daily || [],
      monthly: performances?.monthly || [],
    }
  }

  indicators.value.push({
    id,
    performances,
    name,
    type,
    color: color ?? availableColors.value.pop(),
    cagr: null,
    standardDeviation: null,
    peakDrawDown: null,
    sharpeRatio: null,
    marRatio: null,
  })
}

const onRemoveIndicator = (selectedIndicator: number) => {
  indicators.value = indicators.value.filter((indicator, index) => {
    if (selectedIndicator === index) {
      if (indicator.color !== INDEX_COLOR) availableColors.value.push(indicator.color)
      return false
    }
    return true
  })

  setIndicators(indicators.value)
}

const addIndicator = async (indicator: PerformanceChartEntity) => {
  loading.value = true
  showAddIndicatorModal.value = false
  await onAddIndicator(indicator.id, indicator.type, indicator.name, indicator.performances)
  setIndicators(indicators.value)
  loading.value = false
}

const getPlayersDetail = async (ids: string[] | number[], type: string): Promise<object[]> => {
  if (ids.length === 0) {
    return []
  }

  let source = 'strategies'

  if (type === 'ux-wealth') {
    source = 'ux-wealth-strategies'
  }

  const { data: strategy } = await useGet(`${MTE_BASE_URL}/${source}`, {
    filters: ref({ id: ids }),
  })

  return strategy?.data || []
}

onMounted(async () => {
  try {
    if (props.highlightEntity) {
      const entity = props.highlightEntity
      await onAddIndicator(entity?.id, entity?.type, entity?.name, entity?.performances)
    }

    if (props.exchange === 'usa') {
      await onAddIndicator('SPY', 'ticker', 'S&P 500', null, INDEX_COLOR)
    }
    else if (props.exchange === 'india') {
      await onAddIndicator('yahoo:^NSEI', 'ticker', 'Nifty 50', null, INDEX_COLOR)
    }

    if (props.entities) {
      await Promise.all(
        props.entities.map(entity =>
          onAddIndicator(entity?.id, entity?.type, entity?.name, entity?.performances),
        ),
      )
    }

    if (!route.query?.indicators) {
      return
    }

    const uxWealthIds: string[] = []
    const mteIds: string[] = []
    const tickerIndicators: Array<{ id: string, type: string }> = []

    const indicatorList = (
      Array.isArray(route.query.indicators)
        ? route.query.indicators
        : route.query.indicators.split('|')
    ).filter((v): v is string => v !== null)

    for (const indicator of indicatorList) {
      const [id, rawType] = indicator.split(',')
      const type = rawType?.toLowerCase()

      if (!id || !type) continue

      if (type === 'strategy') mteIds.push(id)
      else if (type === 'ux-wealth') uxWealthIds.push(id)
      else if (type === 'ticker') tickerIndicators.push({ id, type })
    }

    const [mteStrategies, uxWealthStrategies] = await Promise.all([
      getPlayersDetail(mteIds, 'strategy'),
      getPlayersDetail(uxWealthIds, 'ux-wealth'),
    ])

    await Promise.all([
      ...tickerIndicators.map(({ id, type }) => onAddIndicator(id, type, id)),
      ...mteStrategies.map(s => onAddIndicator(s.id, 'strategy', s.name)),
      ...uxWealthStrategies.map(s => onAddIndicator(s.id, 'ux-wealth', s.name)),
    ])
  }
  finally {
    setIndicators(indicators.value)
    loading.value = false
  }
})

watch(
  () => indicators.value.map(i => i.id),
  () => emit('update:indicators', indicators.value.slice(props.highlightEntity ? 2 : 1)),
)
</script>
