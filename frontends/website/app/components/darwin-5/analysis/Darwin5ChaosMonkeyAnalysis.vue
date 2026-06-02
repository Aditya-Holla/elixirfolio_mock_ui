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
  chartConfiguration: {
    type: Object,
    default: () => {},
  },
  disableRiskLevelSelector: {
    type: Boolean,
    default: false,
  },
})

const toast = useToast()
const isLoading = defineModel('loading', { type: Boolean, default: false })
const riskLevel = defineModel('riskLevel', { type: [String, null], default: null })
const { chaosMonkeyPercentageOptions, chaosTypeOptions, selectedRiskLevelOptions } = useDarwin5ParameterOptions()

const darwinState = inject('configuration')

const riskLevelsOptions = ref(selectedRiskLevelOptions(darwinState?.value?.configuration?.risk_levels || []))

if (riskLevel.value === null) {
  riskLevel.value = String(riskLevelsOptions.value[0]?.value)
}

const isShowResult = ref(false)
const chartKey = ref(null)
const chartData = ref({ data: [], layout: {} })

const metrics = ref({})

const state = ref({
  configuration: darwinState?.value?.configuration || {},
  players: darwinState?.value?.players
    .filter((player: Player) => player.id != null)
    .map((player: Player) => ({
      id: player.id,
      name: player.name,
      type: player.type,
      min: player.min,
      max: player.max,
    })),
  iterations: 5,
  chaos_type: 'unsystematic',
  chaos_monkey_percentage: 0.03,
})

const iterationOptions = [5, 10, 15, 20]

const resetResult = () => {
  isShowResult.value = false
  metrics.value = {}
}

watch(riskLevel, () => {
  resetResult()
})

const setCoordinates = async () => {
  resetResult()
  isLoading.value = true

  const _configuration = {
    ...state.value.configuration,
    chaos_type: state.value.chaos_type,
    chaos_monkey_percentage: Number(state.value.chaos_monkey_percentage),
  }

  try {
    const { data, error } = await usePost(
      '/optimize/darwin-v5/chaos-monkey-analysis',
      {
        optimization_id: props.optimizationId,
        configuration: _configuration,
        players: state.value.players,
        iterations: Number(state.value.iterations),
        riskLevel: riskLevel.value,

      },
      {
        options: {
          key: `chaos-monkey-analysis`,
          lazy: false,
        },
      },
    )

    if (error) {
      toast.add({ title: 'Something went wrong.', color: 'error' })
      return
    }

    chartData.value = JSON.parse(data?.data?.plot_data)
    metrics.value = data?.data?.metrics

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
    <h3 class="text-base font-bold lg:text-lg">
      Chaos Monkey Fan Analysis (Hypothetical)
    </h3>
    <AnalysisConsole
      class="mt-4"
      :loading="isLoading"
      :show-result="isShowResult"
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
        <SelectField
          v-model="state.chaos_type"
          label="Chaos Type"
          class="text-xs lg:w-52 print:w-52"
          field-key="chaos-type"
          :can-clear="false"
          :can-deselect="false"
          :options="chaosTypeOptions"
          @change="resetResult"
        />
        <SelectField
          v-model="state.chaos_monkey_percentage"
          label="Chaos Monkey Percentage"
          class="text-xs lg:w-52 print:w-52"
          field-key="chaos_monkey_percentage"
          :can-clear="false"
          :can-deselect="false"
          :options="chaosMonkeyPercentageOptions"
          @change="resetResult"
        />
        <SelectField
          v-model="state.iterations"
          label="Iterations"
          class="text-xs lg:w-52 print:w-52"
          field-key="iterations"
          :can-clear="false"
          :can-deselect="false"
          :options="iterationOptions"
          @change="resetResult"
        />
      </template>

      <template #chart>
        <div id="chaos_monkey_chart">
          <Darwin5MetricsTable :metrics="metrics" />
          <PlotlyChart
            :key="`ef-${chartKey}`"
            :data="chartData.data"
            :layout="chartData.layout"
            :config="chartConfiguration"
          />
        </div>
      </template>
    </AnalysisConsole>
  </div>
</template>
