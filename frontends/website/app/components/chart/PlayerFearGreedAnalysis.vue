<script setup lang="ts">
const props = withDefaults(defineProps<{
  id: number
  accountType: string
  bypassRestriction?: boolean
  autoAnalyze?: boolean
  defaultChartType?: string
  defaultSamplingFrequency?: string
  isDisableChartTypeSelector?: boolean
  chartConfiguration?: object
  slippagePercentage?: number
  disableConsole?: boolean
}>(), {
  bypassRestriction: false,
  autoAnalyze: false,
  defaultChartType: 'scatter',
  defaultSamplingFrequency: 'M',
  isDisableChartTypeSelector: false,
  slippagePercentage: 0,
  chartConfiguration: () => ({}),
  disableConsole: false,
})

const emit = defineEmits(['samplingFrequencyChanged'])
const isLoading = defineModel('loading', { type: Boolean, default: false })

const chartRef = useTemplateRef('fearGreedChart')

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
      '/fear-greed-analysis',
      {
        player_id: props.id,
        player_type: props.accountType,
        chart_type: selectedChartType.value,
        sampling_frequency: samplingFrequency.value,
        slippage_percentage: props.slippagePercentage,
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

watch(() => props.slippagePercentage, () => resetResult())
</script>

<template>
  <Darwin5FearGreedChart
    ref="fearGreedChart"
    v-model:is-loading="isLoading"
    :auto-analyze="autoAnalyze"
    :chart-id="chartID"
    :analyze-function="setCoordinates"
    :bypass-restriction="bypassRestriction"
    :chart-configuration="chartConfiguration"
    :disable-console="disableConsole"
  >
    <template #params>
      <SelectField
        v-if="!isDisableChartTypeSelector"
        v-model="selectedChartType"
        label="Chart Type"
        :options="chartTypeOptions"
        :can-clear="false"
        :can-deselect="false"
        class="w-32 lg:w-52"
        @change="resetResult"
      />
      <SelectField
        v-model="samplingFrequency"
        label="Sampling Frequency"
        :options="samplingFrequencyOptions"
        :can-clear="false"
        :can-deselect="false"
        class="w-32 lg:w-52"
        @change="onSamplingFrequencyChanged"
      />
    </template>
  </Darwin5FearGreedChart>
</template>
