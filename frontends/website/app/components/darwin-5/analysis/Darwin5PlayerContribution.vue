<script setup lang="ts">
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
  isDisableAnalysisTypeSelector: {
    type: Boolean,
    default: false,
  },
  chartConfiguration: {
    type: Object,
    default: () => {},
  },
})

const toast = useToast()
const isLoading = defineModel('loading', { type: Boolean, default: false })
const period = defineModel('period', { type: [Number, null], default: null })

// darwinState is provided by the parent page via provide('configuration', state)
const darwinState = inject<Ref<{ players: Player[] }>>('configuration')

const { periodOptions } = useDarwin5ParameterOptions()

const AnalysisTypeOptions = [
  { label: 'Player Contribution', value: 'player_contribution' },
  { label: 'Efficient Frontier', value: 'efficient_frontier' },
  { label: 'Player Analysis Table', value: 'player_table' },
  { label: 'Draft Board', value: 'draft_board' },
]
const analysisType = ref(props.defaultAnalysisType)

const effectiveAnalysisType = computed(() =>
  ['player_table', 'draft_board'].includes(analysisType.value)
    ? 'player_contribution'
    : analysisType.value,
)

const isShowResult = ref(false)
const chartKey = ref(null)

type AnalyticsPoint = { ticker?: string, player?: string, cluster_label?: string, mvp_score?: number, is_foundation?: boolean }
type AnalyticsBundle = {
  players?: AnalyticsPoint[]
  quadrant?: { points?: AnalyticsPoint[] }
}

const analyticsBundle = ref<AnalyticsBundle | null>(null)
const analyticsData = computed<AnalyticsPoint[]>(() => analyticsBundle.value?.players ?? [])

// Derived from darwinState so any external change (player list toggle) is reflected automatically
const excludedPlayers = computed<string[]>(() =>
  (darwinState?.value?.players || [])
    .filter(p => p.isExcluded && p.name != null)
    .map(p => p.name as string),
)

const setPlayerExcluded = (player: string, excluded: boolean) => setPlayersExcluded([player], excluded)

const setPlayersExcluded = (players: string[], excluded: boolean) => {
  if (!players.length || !darwinState?.value?.players) return
  const playerSet = new Set(players)
  darwinState.value.players = darwinState.value.players.map(p => ({
    ...p,
    isExcluded: p.name == null ? p.isExcluded : playerSet.has(p.name) ? excluded : p.isExcluded,
  }))
}

// Chart composables receive the full bundle + excluded players list.
// Excluded players are dimmed (opacity 0.15) rather than removed.
const efChartData = useEfficientFrontierChart(analyticsBundle, excludedPlayers)
const pcChartData = usePlayerContributionChart(analyticsBundle, excludedPlayers)
const chartData = computed(() =>
  analysisType.value === 'efficient_frontier' ? efChartData.value : pcChartData.value,
)

const resetResult = () => {
  isShowResult.value = false
}

watch(effectiveAnalysisType, resetResult)

const setCoordinates = async () => {
  resetResult()
  isLoading.value = true

  try {
    const { data, error } = await usePost(
      '/optimize/darwin-v5/player-analysis',
      {
        optimization_id: props.optimizationId,
        analysis_type: effectiveAnalysisType.value,
        period: period.value,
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

    analyticsBundle.value = data?.data?.analytics_data ?? null

    chartKey.value = Number(Math.random() * 100).toFixed(2)
    isShowResult.value = true
  }
  finally {
    isLoading.value = false
  }
}

watch(period, setCoordinates)

const onChartPointClick = ({ label }: { label?: string }) => {
  const player = String(label || '').replace(' ◑', '').trim()
  if (player) setPlayerExcluded(player, !excludedPlayers.value.includes(player))
}

onMounted(async () => {
  if (props.autoAnalyze) {
    await setCoordinates()
  }
})
</script>

<template>
  <div>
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
          class="text-xs lg:w-52 print:w-52"
          field-key="analysis_type"
          :can-clear="false"
          :can-deselect="false"
          :options="AnalysisTypeOptions"
        />
        <GroupFieldSelector
          v-model="period"
          :options="periodOptions"
          option-value="period"
          :disabled="isLoading"
          label="Offset Period"
        />
        <UDropdownMenu
          :items="excludedPlayers.map(p => ({
            label: p,
            onSelect: () => setPlayerExcluded(p, false),
          }))"
          :disabled="excludedPlayers.length === 0"
        >
          <UButton
            color="neutral"
            variant="outline"
            icon="i-lucide-ban"
            :label="`Excluded (${excludedPlayers.length})`"
            :disabled="excludedPlayers.length === 0"
          />
          <template #item-trailing>
            <UIcon
              name="i-lucide-undo-2"
              class="size-4"
            />
          </template>
        </UDropdownMenu>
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
          <Darwin5PlayerAnalyticsTable
            v-if="analysisType === 'player_table'"
            :players="analyticsData"
            :excluded-players="excludedPlayers"
            @exclude-players="setPlayersExcluded($event, true)"
            @include-players="setPlayersExcluded($event, false)"
          />
          <Darwin5DraftBoardView
            v-else-if="analysisType === 'draft_board'"
            :players="analyticsData"
            :excluded-players="excludedPlayers"
            :on-exclude-players="(players: string[]) => setPlayersExcluded(players, true)"
            :on-include-players="(players: string[]) => setPlayersExcluded(players, false)"
          />
          <PlotlyChart
            v-else
            :key="`chart-${chartKey}`"
            :data="chartData.data"
            :layout="chartData.layout"
            :config="chartConfiguration"
            @point-click="onChartPointClick"
          />
        </div>
      </template>
    </AnalysisConsole>
  </div>
</template>
