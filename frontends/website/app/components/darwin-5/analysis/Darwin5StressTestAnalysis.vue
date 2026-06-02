<script setup lang="ts">
import PlotlyChart from '~/components/chart/PlotlyChart.vue'
import SelectField from '~/components/app/form/SelectField.vue'

const props = defineProps({
  optimizationId: {
    type: String,
    required: true,
  },
  autoAnalyze: {
    type: Boolean,
    default: false,
  },
  disableConsole: {
    type: Boolean,
    default: false,
  },
  disableRiskLevelSelector: {
    type: Boolean,
    default: false,
  },
  chartConfiguration: {
    type: Object,
    default: () => ({ staticPlot: true }),
  },
})

const isLoading = defineModel('loading', { type: Boolean, default: false })
const riskLevel = defineModel('riskLevel', { type: [String, null], default: null })
const period = defineModel('period', { type: [Number, null], default: null })
const toast = useToast()
const darwinState = inject('configuration')
const { selectedRiskLevelOptions, periodOptions } = useDarwin5ParameterOptions()

const riskLevelsOptions = ref(selectedRiskLevelOptions(darwinState?.value?.configuration?.risk_levels || []))

if (riskLevel.value === null) {
  riskLevel.value = String(riskLevelsOptions.value[0]?.value)
}

const isShowResult = ref(false)
const chartKey = ref(null)
const chartData = ref({ data: [], layout: {} })

const resetResult = () => {
  chartData.value = { data: [], layout: {} }
  isShowResult.value = false
}

watch(riskLevel, () => {
  resetResult()
})

watch(period, async () => {
  await setCoordinates()
})

const setCoordinates = async () => {
  resetResult()
  isLoading.value = true

  try {
    const { data, error } = await usePost(
      '/optimize/darwin-v5/player-analysis',
      {
        optimization_id: props.optimizationId,
        analysis_type: 'portfolio_stress_test',
        risk_level: riskLevel.value,
        period: period.value,
      },
      {
        options: {
          key: 'portfolio_stress_test',
        },
      },
    )

    if (error) {
      toast.add({ title: 'Something went wrong.', color: 'error' })
      return
    }

    const stressTestData = data?.data

    if (stressTestData?.plot_data) {
      chartData.value = JSON.parse(stressTestData.plot_data)
    }

    chartKey.value = Number(Math.random() * 100).toFixed(2)
    isShowResult.value = true
  }
  finally {
    isLoading.value = false
  }
}

defineExpose({
  analyze: setCoordinates,
})

onMounted(async () => {
  if (props.autoAnalyze) {
    await setCoordinates()
  }
})
</script>

<template>
  <div>
    <h3 class="text-base font-bold lg:text-lg">
      Stress Test
    </h3>
    <AnalysisConsole
      class="mt-4"
      :loading="isLoading"
      :show-result="isShowResult"
      :show-console="!disableConsole"
      @analyze="setCoordinates"
    >
      <template #params>
        <SelectField
          v-if="!disableRiskLevelSelector"
          v-model="riskLevel"
          label="Risk Level"
          class="text-xs lg:w-52 print:w-52"
          field-key="risk_level"
          :can-clear="false"
          :can-deselect="false"
          :options="riskLevelsOptions"
        />
        <GroupFieldSelector
          v-model="period"
          :options="periodOptions"
          option-value="period"
          :disabled="isLoading"
          label="Offset Period"
        />
      </template>

      <template #chart>
        <div
          id="stress_test_chart"
          class="overflow-x-auto"
        >
          <PlotlyChart
            v-if="chartData.data.length > 0"
            :key="`stress-test-${chartKey}`"
            :data="chartData.data"
            :layout="chartData.layout"
            :config="chartConfiguration"
            class="w-250 lg:w-full"
          />
          <div
            v-else
            class="mt-12 text-center"
          >
            Stress test data not available.
          </div>
        </div>
      </template>
    </AnalysisConsole>
  </div>
</template>
