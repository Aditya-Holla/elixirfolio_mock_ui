<script setup lang="ts">
import PlotlyChart from '~/components/chart/PlotlyChart.vue'

const props = defineProps({
  optimizationId: {
    type: String,
    required: true,
  },
  defaultChartType: {
    type: String,
    default: 'timeline',
  },
  isDisableChartTypeSelector: {
    type: Boolean,
    default: false,
  },
  disableRiskLevelSelector: {
    type: Boolean,
    default: false,
  },
  autoAnalyze: {
    type: Boolean,
    default: true,
  },
  chartConfiguration: {
    type: Object,
    default: () => {},
  },
  allowAddIndicator: {
    type: Boolean,
    default: true,
  },
  hidePerformanceChart: {
    type: Boolean,
    default: false,
  },
})

const indicators = defineModel('indicators', { required: true, type: Array })
const isLoading = defineModel('loading', { type: Boolean, default: false })
const riskLevels = defineModel('riskLevels', { type: [Array, null], default: null })
const period = defineModel('period', { type: [Number, null], default: null })

const route = useRoute()
const toast = useToast()
const runtimeConfig = useRuntimeConfig()
const darwinState = inject('configuration')
const { selectedRiskLevelOptions, periodOptions } = useDarwin5ParameterOptions()

const query = route.query
const MTE_BASE_URL = runtimeConfig.public.MTE_BASE_URL
const _selectedRiskLevels: string[] = darwinState?.value?.configuration?.risk_levels || []
const riskLevelsOptions = ref(selectedRiskLevelOptions(_selectedRiskLevels))

if (riskLevels.value === null) {
  riskLevels.value = []
}

const isShowResult = ref(false)
const chartKey = ref(null)
const performanceChart = ref({ data: [], layout: {} })
const metrics = ref({})
const chartTypeOptions = [
  { label: 'Scatter', value: 'scatter' },
  { label: 'Timeline', value: 'timeline' },
]

const selectedChartType = ref(props.defaultChartType)

const resetResult = () => {
  isShowResult.value = false
}

watch(riskLevels, () => {
  resetResult()
})

watch(period, async () => {
  await setCoordinates()
})

const getPlayersDetail = async (ids: number[], type: string): Promise<object[]> => {
  if (ids.length === 0) {
    return []
  }

  const sources = {
    'mte-strategy': { source: `${MTE_BASE_URL}/strategies` },
    'ux-wealth-strategy': { source: `${MTE_BASE_URL}/ux-wealth-strategies` },
  }

  const selectedSource = sources[type]

  if (!selectedSource) {
    return []
  }

  const { data: strategy } = await useGet(selectedSource.source, {
    filters: ref({ id: ids }),
  })

  return strategy?.data || []
}

const getQueryIndicators = async () => {
  if (query?.indicators) {
    const _indicators: object[] = []
    const mteStrategyIDs: number[] = []
    const uxWealthStrategyIDs: number[] = []

    query?.indicators?.split('|')?.forEach((indicator: string) => {
      const id = indicator.split(',')[0]
      const type = String(indicator.split(',')[1]).toLowerCase()

      if (type === 'ticker') {
        _indicators.push({
          id,
          type,
          name: id?.toUpperCase(),
        })
      }

      if (type === 'mte-strategy') {
        mteStrategyIDs.push(Number(id))
      }

      if (type === 'ux-wealth-strategy') {
        uxWealthStrategyIDs.push(Number(id))
      }
    })

    const mteStrategies = await getPlayersDetail(mteStrategyIDs, 'mte-strategy')
    const uxWealthStrategies = await getPlayersDetail(uxWealthStrategyIDs, 'ux-wealth-strategy')

    mteStrategies.forEach((strategy: object) => {
      _indicators.push({
        id: strategy?.id,
        type: 'mte-strategy',
        name: strategy?.name,
      })
    })

    uxWealthStrategies.forEach((strategy: object) => {
      _indicators.push({
        id: strategy?.id,
        type: 'ux-wealth-strategy',
        name: strategy?.name,
      })
    })

    return _indicators
  }
  return []
}

indicators.value = await getQueryIndicators()

const setCoordinates = async () => {
  resetResult()
  isLoading.value = true

  try {
    const { data, error } = await usePost(
      '/optimize/darwin-v5/player-analysis',
      {
        optimization_id: props.optimizationId,
        chart_type: selectedChartType.value,
        analysis_type: 'performance',
        risk_levels: riskLevels.value,
        period: period.value,
        indicators: [...indicators.value],
        include_players: true,
      },
      {
        options: {
          key: 'performance',
        },
      },
    )

    if (error) {
      toast.add({ title: 'Something went wrong.', color: 'error' })
      return
    }

    const performanceData = data?.data

    performanceChart.value = JSON.parse(performanceData?.plot_data)
    metrics.value = JSON.parse(performanceData?.portfolio_metrics) || {}

    chartKey.value = Number(Math.random() * 100).toFixed(2)
    isShowResult.value = true
  }
  finally {
    isLoading.value = false
  }
}

const onChangeIndicators = (_indicators: object[]) => {
  indicators.value = [..._indicators]
  resetResult()
}

onMounted(async () => {
  if (props.autoAnalyze) {
    await setCoordinates()
  }
})
</script>

<template>
  <div>
    <h3 class="text-base font-bold lg:text-lg">
      Model Performance and Draw-down (Hypothetical Analysis)
    </h3>
    <AnalysisConsole
      class="mt-4"
      :loading="isLoading"
      :show-result="isShowResult"
      @analyze="setCoordinates"
    >
      <template #params>
        <SelectField
          v-if="!isDisableChartTypeSelector"
          v-model="selectedChartType"
          label="Chart Type"
          class="text-xs lg:w-52 print:w-52"
          field-type="select-field"
          field-key="chart_type"
          :can-clear="false"
          :can-deselect="false"
          :options="chartTypeOptions"
          @change="resetResult"
        />
        <GroupFieldSelector
          v-model="period"
          :options="periodOptions"
          option-value="period"
          :disabled="isLoading"
          label="Offset Period"
        />
        <SelectField
          v-if="!disableRiskLevelSelector"
          v-model="riskLevels"
          label="Risk Levels"
          class="text-xs min-w-52"
          mode="tags"
          field-key="risk_levels"
          :can-clear="false"
          :can-deselect="false"
          :options="riskLevelsOptions"
        />
      </template>

      <template #actions>
        <Darwin5AddIndicatorModel
          v-if="allowAddIndicator"
          :indicators="indicators"
          @update:indicators="onChangeIndicators"
        />
      </template>

      <template #chart>
        <div id="performance_chart">
          <Darwin5MetricsTable :metrics="metrics" />
          <PlotlyChart
            v-if="!hidePerformanceChart"
            :key="`ef-${chartKey}`"
            :data="performanceChart.data"
            :layout="performanceChart.layout"
            :config="chartConfiguration"
          />
        </div>
      </template>
    </AnalysisConsole>
  </div>
</template>
