<script setup lang="ts">
import PlotlyChart from '~/components/chart/PlotlyChart.vue'
import SelectField from '~/components/app/form/SelectField.vue'

const props = defineProps({
  optimizationId: {
    type: String,
    required: true,
  },
  defaultAnalysisType: {
    type: String,
    default: 'player_contribution',
  },
  autoAnalyze: {
    type: Boolean,
    default: false,
  },
  defaultPeriod: {
    type: [Number, null],
    default: 5,
  },
  isDisableAnalysisTypeSelector: {
    type: Boolean,
    default: false,
  },
})

const toast = useToast()
const emit = defineEmits(['periodChanged'])

const isLoading = ref(false)
const isShowResult = ref(false)
const chartKey = ref(null)
const chartData = ref({ data: [], layout: {} })
const AnalysisTypeOptions = [
  { label: 'Player Contribution', value: 'player_contribution' },
  { label: 'Efficient Frontier', value: 'efficient_frontier' },
]
const analysisType = ref(props.defaultAnalysisType)
const periodOptions = [
  { label: '1Y', period: 1 },
  { label: '2Y', period: 2 },
  { label: '3Y', period: 3 },
  { label: '5Y', period: 5 },
  { label: 'MAX', period: null },
]

const setDefaultPeriod = () =>
  periodOptions.find((option: object) => option.period == props.defaultPeriod)

const selectedPeriod = ref(setDefaultPeriod())

const resetResult = () => {
  isShowResult.value = false
}

const setCoordinates = async () => {
  resetResult()
  isLoading.value = true

  try {
    const { data, error } = await usePost(
      `/player-analysis`,
      {
        optimization_id: props.optimizationId,
        analysis_type: analysisType.value,
        period: selectedPeriod.value.period,
      },
      {
        options: {
          key: 'player-analysis',
        },
      },
    )

    if (error) {
      toast.add({ title: 'Something went wrong.', color: 'error' })
      return
    }

    chartData.value = JSON.parse(data?.data?.plot_data)

    chartKey.value = Number(Math.random() * 100).toFixed(2)
    isShowResult.value = true
  }
  finally {
    isLoading.value = false
  }
}

const selectedPeriodLabel = computed({
  get: () => selectedPeriod.value?.label ?? '',
  set: (label) => {
    const option = periodOptions.find(o => o.label === label)
    if (option) onSelectPeriod(option)
  },
})

const onSelectPeriod = (option: object) => {
  selectedPeriod.value = option
  resetResult()
  emit('periodChanged', option?.period)
}

onMounted(async () => {
  if (props.autoAnalyze) {
    await setCoordinates()
  }
})
</script>

<template>
  <AnalysisConsole
    :loading="isLoading"
    :show-result="isShowResult"
    @analyze="setCoordinates"
  >
    <template #params>
      <SelectField
        v-if="!isDisableAnalysisTypeSelector"
        v-model="analysisType"
        label="Analysis Type"
        class="text-xs lg:w-52"
        field-key="analysis_type"
        :can-clear="false"
        :can-deselect="false"
        :options="AnalysisTypeOptions"
        @change="resetResult"
      />
      <GroupFieldSelector
        v-model="selectedPeriodLabel"
        :options="periodOptions"
        option-value="label"
        label="Offset Period"
      />
    </template>

    <template #tooltip>
      <slot name="toolTipMessage">
        <p>
          Building a portfolio is like assembling a championship-winning
          team—you need the right mix of "players." Some focus on
          delivering alpha (returns), while others specialize in managing
          risk. A balanced lineup smooths out volatility and ensures
          consistent performance. This analysis helps you refine and
          iterate your team to find the perfect blend.
        </p>
        <p>
          In the <strong>Player Contribution</strong> analysis,
          performance of each player is evaluated against a unique
          benchmark: a straight line representing a portfolio with the
          same return but zero volatility. Each player is judged on their
          contribution to both returns and risk reduction. To optimize
          your roster, players with similar behaviors are grouped into
          clusters, helping you spot redundancies and enhance your
          portfolio's overall performance.
        </p>
        <p>
          In the <strong>Efficient Frontier</strong> analysis, each
          players and the portfolios performance is mapped on the
          efficient frontier chart against both return and risk.
        </p>
      </slot>
    </template>

    <template #chart>
      <div :id="`${analysisType}_chart`">
        <PlotlyChart
          :key="`ef-${chartKey}`"
          :data="chartData.data"
          :layout="chartData.layout"
        />
      </div>
    </template>
  </AnalysisConsole>
</template>
