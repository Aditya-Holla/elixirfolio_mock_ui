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
  chartConfiguration: {
    type: Object,
    default: () => {},
  },
  isAllocationAccessible: {
    type: Boolean,
    default: true,
  },
  bypassRestriction: {
    type: Boolean,
    default: false,
  },
  disableRiskLevelSelector: {
    type: Boolean,
    default: false,
  },
})

const toast = useToast()
const isLoading = defineModel('loading', { type: Boolean, default: false })
const riskLevel = defineModel('riskLevel', { type: [String, null], default: null })
const period = defineModel('period', { type: [Number, null], default: null })
const darwinState = inject('configuration')

const { selectedRiskLevelOptions, periodOptions } = useDarwin5ParameterOptions()

const riskLevelsOptions = ref(selectedRiskLevelOptions(darwinState?.value?.configuration?.risk_levels || []))

if (riskLevel.value === null) {
  riskLevel.value = String(riskLevelsOptions.value[0]?.value)
}

type GroupByOption = 'player' | 'tag'

const isShowResult = ref(false)
const chartKey = ref(null)
const allocationChart = ref({ data: [], layout: {} })
const groupBy = ref<GroupByOption>('player')
const tagMap = ref<Record<string, string>>({})

const groupByOptions = [
  { label: 'Player', value: 'player' },
  { label: 'Tag', value: 'tag' },
]

const formatTagLabel = (tag: string): string => {
  return tag.replace(/-/g, ' ').toUpperCase()
}

const extractSymbol = (traceName: string): string => {
  const match = traceName?.match(/^(\S+)\s*[–-]/)
  return match ? match[1] : traceName?.trim() || ''
}

const fetchTickerTags = async (traces: any[]) => {
  const symbols = traces
    .map(trace => extractSymbol(trace.name))
    .filter(Boolean)

  if (!symbols.length) return

  const { data, error } = await usePost('/tickers/fields', { symbols })
  if (!error && data?.data) {
    const map: Record<string, string> = {}
    data.data.forEach((ticker: Record<string, string>) => {
      const tag = ticker.tags?.find((t: Record<string, string>) => t.type === 'asset-type')
      map[ticker.symbol] = tag?.slug?.en || tag?.name || 'other'
    })
    tagMap.value = map
  }
}

const groupedChartData = computed(() => {
  const traces = allocationChart.value.data
  if (!traces?.length) return []

  const groups: Record<string, string> = {}

  for (const trace of traces) {
    const symbol = extractSymbol(trace.name)
    const tag = tagMap.value[symbol] || 'other'

    if (!groups[tag]) {
      groups[tag] = {
        x: [...trace.x],
        y: trace.y.map((v: number) => v || 0),
        name: formatTagLabel(tag),
        type: trace.type || 'bar',
        marker: trace.marker ? { ...trace.marker } : undefined,
      }
    }
    else {
      for (let i = 0; i < trace.y.length; i++) {
        groups[tag].y[i] = (groups[tag].y[i] || 0) + (trace.y[i] || 0)
      }
    }
  }

  return Object.values(groups)
})

const activeChartData = computed(() => {
  if (groupBy.value === 'tag') return groupedChartData.value
  return allocationChart.value.data
})

const resetResult = () => {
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
        analysis_type: 'allocation',
        risk_level: riskLevel.value,
        period: period.value,
      },
      {
        options: {
          key: 'allocation',
        },
      },
    )

    if (error) {
      toast.add({ title: 'Something went wrong.', color: 'error' })
      return
    }

    const allocationData = data?.data

    allocationChart.value = JSON.parse(allocationData?.plot_data)

    await fetchTickerTags(allocationChart.value.data || [])

    chartKey.value = Number(Math.random() * 100).toFixed(2)
    isShowResult.value = true
  }
  finally {
    isLoading.value = false
  }
}

onMounted(async () => {
  if (props.autoAnalyze) {
    if (props.bypassRestriction || props.isAllocationAccessible) {
      await setCoordinates()
    }
  }
})
</script>

<template>
  <AuthenticationOverlay
    message="Please login to view allocations"
    :bypass="bypassRestriction"
    @logged-in="setCoordinates"
  >
    <RestrictedContentOverlay
      :is-restricted="!isAllocationAccessible"
    >
      <AnalysisConsole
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
          <GroupFieldSelector
            v-model="period"
            :options="periodOptions"
            option-value="period"
            :disabled="isLoading"
            label="Offset Period"
          />
          <SelectField
            v-model="groupBy"
            :disabled="!isShowResult"
            label="Group by"
            class="w-28"
            :can-clear="false"
            :can-deselect="false"
            :options="groupByOptions"
          />
        </template>

        <template #chart>
          <div id="performance_chart">
            <PlotlyChart
              :key="`ef-${chartKey}-${groupBy}`"
              :data="activeChartData"
              :layout="allocationChart.layout"
              :config="chartConfiguration"
            />
          </div>
        </template>
      </AnalysisConsole>

      <template #message>
        <p>
          Please contact us at <strong>tellmemore@mystockdna.com</strong> to access the allocations.
        </p>
      </template>
    </RestrictedContentOverlay>
  </AuthenticationOverlay>
</template>
