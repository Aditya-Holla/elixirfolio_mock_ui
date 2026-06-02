<script setup lang="ts">
import colors from 'tailwindcss/colors'
import BarChart from '~/components/app/ui/chart/BarChart.vue'
import DateSelector from '~/components/app/ui/chart/DateSelector.vue'
import LineChart from '~/components/app/ui/chart/LineChart.vue'

const props = withDefaults(defineProps<{
  entities: { name: string, performances: { date: string, performance: number }[] }[]
  allowFilter?: boolean
  chartType?: string
  stacked?: boolean
  fill?: boolean
  scales?: Record<string, Record<string, unknown>>
  plugIns?: Record<string, unknown>
  compareWith?: string
  defaultPeriod?: number | null
}>(), {
  allowFilter: false,
  chartType: 'line',
  stacked: false,
  fill: false,
  scales: () => ({}),
  plugIns: () => ({}),
  compareWith: 'SPY',
  defaultPeriod: null,
})

const emit = defineEmits(['periodChanged'])
const { isLessThenLarge } = useScreenBreakPoints()
const { pad, tickSkipper, colorTemplate } = useChart()

const pickedColors = useColorPicker(props.entities.length, colorTemplate)

const periodOptions = [
  { label: '1Y', period: 12 },
  { label: '2Y', period: 24 },
  { label: '3Y', period: 36 },
  { label: '5Y', period: 60 },
  { label: 'MAX', period: null },
]

const indicators = ref<{ name: string, performance: { date: string, performance: number }[] }[]>([])
const chartDataset = ref<object[]>([])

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
  onChange: () => setIndicators(indicators.value),
  onPeriodChange: period => emit('periodChanged', period),
})

const chartRef = useTemplateRef('chartRef')
const animation = ref(true)

const chartOptions = computed(() => ({
  responsive: true,
  animation: animation.value,
  maintainAspectRatio: false,
  interaction: {
    intersect: false,
    mode: 'index',
  },
  scales: {
    x: {
      ...props.scales?.x,
      stacked: props.stacked,
      grid: {
        display: false,
      },
      ticks: {
        autoSkip: false,
        callback: function (val, index, ticks) {
          const label = this.getLabelForValue(val)
          return tickSkipper(11, ticks.length, index) ? label : ''
        },
        minRotation: 0,
        maxRotation: isLessThenLarge.value ? 30 : 0,
        font: {
          family: 'Cousine',
        },
      },
    },
    y: {
      ...props.scales?.y,
      stacked: props.stacked,
      grid: {
        color: colors.slate[200],
        borderDash: [8, 4],
      },
      ticks: {
        callback: function (val, _index) {
          return pad(val.toFixed(2))
        },
        font: {
          family: 'Cousine',
        },
      },
    },
  },
  plugins: {
    legend: {
      display: false,
    },
    ...props.plugIns,
  },
  elements: {
    point: {
      radius: 0,
    },
  },
}))

const chartData = {
  type: props.chartType,
  datasets: chartDataset.value,
}

const setIndicators = (indicators: { name: string, performance: { date: string, performance: number }[] }[]): void => {
  chartDataset.value.length = 0
  const { startAt, endAt } = getDateRange(indicators.map(i => i.performance))

  indicators.forEach((indicator, index) => {
    if (indicator.performance.length === 0) {
      return
    }

    let performance = indicatorFilter(
      indicator.performance,
      startAt,
      endAt,
      selectedPeriod.value?.period,
    )
    performance = performance.map(
      i => new Object({ x: i.date, y: i.performance }),
    )
    chartDataset.value.push({
      label: indicator.name,
      backgroundColor: pickedColors[index].bgColor,
      data: performance,
      borderColor: pickedColors[index].highLightColor,
      borderWidth: indicator.name === props.compareWith ? 3 : 2,
      fill: props.fill,
      barPercentage: 1.0,
      categoryPercentage: 1.0,
    })
  })
}

const onAddIndicator = (name: string, performance: { date: string, performance: number }[]) => {
  indicators.value.push({ performance, name })
}

const onPrintChange = (mql: MediaQueryListEvent) => {
  if (mql.matches) {
    animation.value = false
    chartRef.value?.chart?.resize()
  }
}

watch(
  () => props.entities,
  (newEntities) => {
    indicators.value.length = 0
    newEntities.forEach(entity => onAddIndicator(entity.name, entity.performances))
    setIndicators(indicators.value)
  },
)

onMounted(() => {
  indicators.value.length = 0
  props.entities.forEach(entity => onAddIndicator(entity.name, entity.performances))
  setIndicators(indicators.value)

  window.matchMedia('print').addEventListener('change', onPrintChange)
})

onUnmounted(() => {
  window.matchMedia('print').removeEventListener('change', onPrintChange)
})
</script>

<template>
  <div>
    <div
      v-show="props.allowFilter"
      class="flex justify-between space-x-8 lg:justify-end"
    >
      <GroupFieldSelector
        v-model="selectedPeriodLabel"
        :options="periodOptions"
        option-value="label"
      >
        <DateSelector
          :active="dateFilterSelected"
          @toggle="onDateFilterSelect"
          @date-range="onDateRangeSelect"
        />
      </GroupFieldSelector>
      <slot name="additional" />
    </div>
    <LineChart
      v-if="props.chartType == 'line'"
      ref="chartRef"
      :chart-options="chartOptions"
      :chart-data="chartData"
      class="mt-4 h-80"
    />
    <BarChart
      v-if="props.chartType == 'bar'"
      ref="chartRef"
      :chart-options="chartOptions"
      :chart-data="chartData"
      class="mt-4 h-80"
    />
  </div>
</template>
