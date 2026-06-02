<script setup lang="ts">
import PlotlyChart from '~/components/chart/PlotlyChart.vue'

const props = withDefaults(defineProps<{
  analyzeFunction: () => object
  chartId: string
  bypassRestriction?: boolean
  autoAnalyze?: boolean
  disableConsole?: boolean
  chartConfiguration?: object
}>(), {
  bypassRestriction: false,
  autoAnalyze: false,
  disableConsole: false,
  chartConfiguration: () => ({}),
})

const isLoading = defineModel('loading', { type: Boolean, default: false })
const toast = useToast()

const isShowResult = ref(false)
const chartKey = ref(null)
const fearGreedChart = ref({ data: [], layout: {} })
const fearGreedData = ref({ wins: null, losses: null })

const resetResult = () => {
  isShowResult.value = false
}

const setCoordinates = async () => {
  resetResult()
  isLoading.value = true

  try {
    const fearGreed = await props.analyzeFunction()

    if (fearGreed == null) {
      toast.add({
        title: 'Error',
        description: `Something went wrong.`,
        icon: 'i-lucide-circle-alert',
        color: 'error',
      })
      return
    }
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

defineExpose({
  resetResult,
  setCoordinates,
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
        :show-console="!disableConsole"
        @analyze="setCoordinates"
      >
        <template #params>
          <slot name="params" />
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
          <div :id="chartId">
            <div class="flex flex-col justify-between space-y-8 lg:flex-row lg:space-y-0">
              <p class="lg:w-3/5">
                This chart shows simulated model returns relative to benchmark returns across historical periods.
                The quadrant labels ("Fear," "Greed," "Happy," and "Ecstatic") are descriptive metaphors for market environments based on observed return patterns.
                The figures reflect the number of simulated periods in which model returns were greater than or less than benchmark returns.
                Results are hypothetical and provided for illustrative purposes only.
              </p>
              <div class="grid grid-cols-2 gap-4">
                <div class="flex flex-col space-y-2 rounded-md border border-t-2 border-t-green-600 p-4">
                  <span> Model Returns > Benchmark Returns </span>
                  <span class="text-2xl font-bold text-green-500">
                    {{ fearGreedData.wins }}
                  </span>
                </div>
                <span class="flex flex-col space-y-2 rounded-md border border-t-2 border-t-red-600 p-4">
                  <span> Model Returns &lt; Benchmark Returns </span>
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
              :config="chartConfiguration"
            />
          </div>
        </template>
      </AnalysisConsole>
    </AuthenticationOverlay>
  </div>
</template>
