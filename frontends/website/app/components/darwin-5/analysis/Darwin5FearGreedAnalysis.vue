<script setup lang="ts">
import SelectField from '~/components/app/form/SelectField.vue'

const props = withDefaults(defineProps<{
  optimizationId: string
  bypassRestriction?: boolean
  autoAnalyze?: boolean
  defaultChartType?: string
  defaultSamplingFrequency?: string
  isDisableChartTypeSelector?: boolean
  disableRiskLevelSelector?: boolean
  disableConsole?: boolean
  chartConfiguration?: object
}>(), {
  bypassRestriction: false,
  autoAnalyze: false,
  defaultChartType: 'scatter',
  defaultSamplingFrequency: 'M',
  isDisableChartTypeSelector: false,
  disableRiskLevelSelector: false,
  disableConsole: false,
  chartConfiguration: () => ({}),
})

const emit = defineEmits(['samplingFrequencyChanged'])
const isLoading = defineModel('loading', { type: Boolean, default: false })
const riskLevel = defineModel('riskLevel', { type: [String, null], default: null })
const darwinState = inject('configuration')
const { selectedRiskLevelOptions } = useDarwin5ParameterOptions()

const chartRef = templateRef('fearGreedChart')
const riskLevelsOptions = ref(selectedRiskLevelOptions(darwinState?.value?.configuration?.risk_levels || []))

if (riskLevel.value === null) {
  riskLevel.value = String(riskLevelsOptions.value[0]?.value)
}

watch(riskLevel, () => {
  resetResult()
})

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
  chartRef.value?.resetResult()
}

const onSamplingFrequencyChanged = (_samplingFrequency: string) => {
  resetResult()
  emit('samplingFrequencyChanged', _samplingFrequency)
}

const setCoordinates = async () => {
  try {
    const { data, error } = await usePost(
      '/optimize/darwin-v5/player-analysis',
      {
        optimization_id: props.optimizationId,
        chart_type: selectedChartType.value,
        sampling_frequency: samplingFrequency.value,
        analysis_type: 'fear_greed',
        risk_level: riskLevel.value,
      },
      {
        options: {
          key: 'fear-greed-analysis',
        },
      },
    )

    if (error) {
      return
    }

    return data?.data
  }
  catch {
    resetResult()
  }
}
</script>

<template>
  <Darwin5FearGreedChart
    ref="fearGreedChart"
    v-model:loading="isLoading"
    :auto-analyze="autoAnalyze"
    :chart-id="chartID"
    :analyze-function="setCoordinates"
    :bypass-restriction="bypassRestriction"
    :disable-console="disableConsole"
    :chart-configuration="chartConfiguration"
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
      <SelectField
        v-model="samplingFrequency"
        label="Sampling Frequency"
        class="text-xs lg:w-52 print:w-52"
        field-key="sampling_frequency"
        :can-clear="false"
        :can-deselect="false"
        :options="samplingFrequencyOptions"
        @change="onSamplingFrequencyChanged"
      />
    </template>
  </Darwin5FearGreedChart>
</template>
