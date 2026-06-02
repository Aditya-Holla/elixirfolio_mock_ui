<script setup lang="ts">
import PlotlyChart from '~/components/chart/PlotlyChart.vue'

const props = defineProps({
  optimizationId: {
    type: String,
    required: true,
  },
  bypassRestriction: {
    type: Boolean,
    default: false,
  },
  autoAnalyze: {
    type: Boolean,
    default: false,
  },
  defaultChartType: {
    type: String,
    default: 'scatter',
  },
  defaultSamplingFrequency: {
    type: String,
    default: 'M',
  },
  isDisableChartTypeSelector: {
    type: Boolean,
    default: false,
  },
})

const toast = useToast()
const emit = defineEmits(['samplingFrequencyChanged'])

const isLoading = ref(false)
const isShowResult = ref(false)
const chartKey = ref(null)
const fearGreedChart = ref({ data: [], layout: {} })
const fearGreedData = ref({ wins: null, losses: null })
const chartTypeOptions = [
  { label: 'Scatter', value: 'scatter' },
  { label: 'Timeline', value: 'timeline' },
]
const samplingFrequencyOptions = [
  { label: 'Monthly', value: 'M' },
  { label: 'Quarterly', value: 'Q' },
  { label: 'Yearly', value: 'Y' },
]
const selectedChartType = ref(props.defaultChartType)
const samplingFrequency = ref(props.defaultSamplingFrequency)

const chartID = computed(() => {
  let id = 'fear_greed_analysis'
  if (selectedChartType.value == 'scatter') {
    id = id + '_monthly'
  }
  else {
    id = id + '_yearly'
  }
  return id + '_chart'
})

const resetResult = () => {
  isShowResult.value = false
}

const onSamplingFrequencyChanged = (_samplingFrequency: string) => {
  resetResult()
  emit('samplingFrequencyChanged', _samplingFrequency)
}

const setCoordinates = async () => {
  resetResult()
  isLoading.value = true

  try {
    const { data, error } = await usePost(
      `/player-analysis`,
      {
        optimization_id: props.optimizationId,
        chart_type: selectedChartType.value,
        sampling_frequency: samplingFrequency.value,
        analysis_type: 'fear_greed',
      },
      {
        options: {
          key: 'fear-greed-analysis',
        },
      },
    )

    if (error) {
      toast.add({ title: 'Something went wrong.', color: 'error' })
      return
    }

    const fearGreed = data?.data

    fearGreedChart.value = JSON.parse(fearGreed?.plot_data)
    fearGreedData.value.wins = fearGreed?.wins
    fearGreedData.value.losses = fearGreed?.losses

    chartKey.value = Number(Math.random() * 100).toFixed(2)
    isShowResult.value = true
  }
  finally {
    isLoading.value = false
  }
}

onMounted(async () => {
  if (props.autoAnalyze) {
    await setCoordinates()
  }
})
</script>

<template>
  <div>
    <AuthenticationOverlay
      message="Please login to view fear and greed analysis."
      :bypass="bypassRestriction"
      @logged-in="setCoordinates"
    >
      <AnalysisConsole
        :loading="isLoading"
        :show-result="isShowResult"
        @analyze="setCoordinates"
      >
        <template #params>
          <SelectField
            v-if="!isDisableChartTypeSelector"
            v-model="selectedChartType"
            label="Chart Type"
            class="text-xs lg:w-52"
            field-type="select-field"
            field-key="chart_type"
            :can-clear="false"
            :can-deselect="false"
            :options="chartTypeOptions"
            @change="resetResult"
          />
          <SelectField
            v-model="samplingFrequency"
            label="Sampling Frequency"
            class="text-xs lg:w-52"
            field-key="sampling_frequency"
            :can-clear="false"
            :can-deselect="false"
            :options="samplingFrequencyOptions"
            @change="onSamplingFrequencyChanged"
          />
        </template>

        <template #tooltip>
          <slot name="toolTipMessage">
            <p>
              Think of each period as a "match" in the investing game. This
              tab tracks how often your portfolio outperformed the benchmark
              and vice-versa.
            </p>
            <p>
              In this game, two powerful emotions drive the play:
              <strong>Fear</strong> and <strong>Greed</strong>. Fear is your
              defensive struggle during portfolio drops, while greed is the
              offensive push during market surges. But then there's
              <strong>frustrated greed</strong>—that nagging disappointment
              when the market soars, but your portfolio doesn't keep pace.
              Darwin, your AI co-pilot, excels at guarding against fear,
              ensuring stability during downturns. However, it may sometimes
              miss satisfying greed during rapid market rallies.
            </p>
          </slot>
        </template>

        <template #chart>
          <div :id="chartID">
            <div class="flex flex-col justify-between space-y-8 lg:flex-row lg:space-y-0">
              <p class="lg:w-3/5">
                The two numbers to the right represent the number of periods where
                the portfolio had a higher return than the benchmark (wins) and the
                number of times the portfolio lost (losses). See how the win-loss
                ratio changes when you change the period of analysis from monthly to
                yearly.
              </p>
              <div class="grid grid-cols-2 gap-4">
                <div class="flex flex-col space-y-2 rounded-md border border-t-2 border-t-green-600 p-4">
                  <span> Portfolio Wins </span>
                  <span class="text-2xl font-bold text-green-500">
                    {{ fearGreedData.wins }}
                  </span>
                </div>
                <span class="flex flex-col space-y-2 rounded-md border border-t-2 border-t-red-600 p-4">
                  <span> Portfolio Loses (GREED) </span>
                  <span class="text-2xl font-bold text-red-500">
                    {{ fearGreedData.losses }}
                  </span>
                </span>
              </div>
            </div>
            <PlotlyChart
              :key="`ef-${chartKey}`"
              :data="fearGreedChart.data"
              :layout="fearGreedChart.layout"
            />
          </div>
        </template>
      </AnalysisConsole>
    </AuthenticationOverlay>
  </div>
</template>
