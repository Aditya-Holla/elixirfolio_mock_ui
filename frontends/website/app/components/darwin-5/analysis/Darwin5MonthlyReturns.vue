<script setup lang="ts">
import PlotlyChart from '~/components/chart/PlotlyChart.vue'

const props = defineProps({
  optimizationId: {
    type: String,
    required: true,
  },
  autoAnalyze: {
    type: Boolean,
    default: false,
  },
  disableRiskLevelSelector: {
    type: Boolean,
    default: false,
  },
})

const isLoading = defineModel('loading', { type: Boolean, default: false })
const riskLevel = defineModel('riskLevel', { type: [String, null], default: null })
const period = defineModel('period', { type: [Number, null], default: null })
const emit = defineEmits(['analyze'])
const toast = useToast()
const darwinState = inject('configuration')
const { selectedRiskLevelOptions, periodOptions } = useDarwin5ParameterOptions()

const riskLevelsOptions = ref(selectedRiskLevelOptions(darwinState?.value?.configuration?.risk_levels || []))

const isShowResult = ref(false)
const chartKey = ref(null)
const monthlyReturnsTable = ref({ data: [], layout: {} })
const chartConfiguration = { staticPlot: true }

const resetResult = () => {
  monthlyReturnsTable.value = { data: [], layout: {} }
  isShowResult.value = false
}

if (riskLevel.value === null) {
  riskLevel.value = String(riskLevelsOptions.value[0]?.value)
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
        analysis_type: 'monthly_returns',
        risk_level: riskLevel.value,
        period: period.value,
      },
      {
        options: {
          key: 'monthly_returns',
        },
      },
    )

    if (error) {
      toast.add({ title: 'Something went wrong.', color: 'error' })
      return
    }

    const monthlyReturnsData = data?.data

    if (monthlyReturnsData?.plot_data) {
      monthlyReturnsTable.value = JSON.parse(monthlyReturnsData.plot_data)
    }

    chartKey.value = Number(Math.random() * 100).toFixed(2)
    isShowResult.value = true
  }
  finally {
    isLoading.value = false
  }
}

const onAnalyze = async () => {
  emit('analyze')
  await setCoordinates()
}

onMounted(async () => {
  if (props.autoAnalyze) {
    await onAnalyze()
  }
})
</script>

<template>
  <div>
    <AnalysisConsole
      :loading="isLoading"
      :show-result="isShowResult"
      @analyze="onAnalyze"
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
          id="performance_chart"
          class="overflow-x-auto"
        >
          <PlotlyChart
            :key="`ef-${chartKey}`"
            :data="monthlyReturnsTable.data"
            :layout="monthlyReturnsTable.layout"
            :config="chartConfiguration"
            class="w-275 lg:w-full"
          />
        </div>
      </template>
    </AnalysisConsole>
  </div>
</template>
