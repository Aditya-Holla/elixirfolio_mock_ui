<script setup lang="ts">
import { v4 as uuidv4 } from 'uuid'
import writeXlsxFile from 'write-excel-file'
import InputField from '~/components/app/form/InputField.vue'
import SelectField from '~/components/app/form/SelectField.vue'
import ToolTip from '~/components/app/ui/ToolTip.vue'
import PreBuiltTeamSelector from '~/components/optimization/PreBuiltTeamSelector.vue'
import UxWealthPreBuiltTeamSelector from '~/components/optimization/UxWealthPreBuiltTeamSelector.vue'
import PlayerListItem from '~/components/optimization/PlayerListItem.vue'
import SubmitButton from '~/components/app/form/SubmitButton.vue'
import Tabs from '~/components/app/ui/tabs/Tabs.vue'
import TabItem from '~/components/app/ui/tabs/TabItem.vue'
import PerformanceChart from '~/components/chart/PerformanceChart.vue'
import { PeriodTypeCode } from '~/enums/PeriodTypeCode'
import ShareDarwinPageLink from '~/components/optimization/ShareDarwinPageLink.vue'
import ExpandableTextView from '~/components/app/ui/ExpandableTextView.vue'

const runtimeConfig = useRuntimeConfig()

const OPTIMISER_URL = runtimeConfig.public.OPTIMISER_URL

const toast = useToast()
const processing = ref(false)
const route = useRoute()

const query = route.query

const showAdvancedOptions = ref(false)
const isQueryConstraintsLoaded = ref(false)
const errors = ref([])

const experiments = query?.enabled_experiments?.split(',') ?? []

const optimisationTypes = ref([
  {
    name: 'Darwin v3.1',
    code: 'MRP',
    description:
      'Darwin acts like a coach for a sports team, deciding which players get playing time. Assets / Players that Darwin can work with can include individual Stocks, Strategies or Generative AI agents that invest in stocks.',
  },
  // { name: 'MVO', code: 'MVO', description: 'MVO description' },
  // { name: 'ERK', code: 'ERK', description: 'ERK description' },
  // { name: 'MQU', code: 'MQU', description: 'MQU description' },
  // { name: 'HRP', code: 'HRP', description: 'HRP description' },
  // { name: 'ERN', code: 'ERN', description: 'ERN description' },
  // { name: 'MSP', code: 'MSP', description: 'MSP description' },
  // { name: 'JNK', code: 'JNK', description: 'JNK description' },
])

const booleanOptions = ref([
  { label: 'Yes', value: 'yes' },
  { label: 'No', value: 'no' },
])

const typeOfPlayers = ref([
  {
    label: 'Stocks / ETFs',
    value: 'ticker',
  },
  {
    label: 'Strategies',
    value: 'strategy',
  },
  { label: 'C2 Strategies', value: 'c2_strategy' },
  { label: 'UXWP Strategies', value: 'uxwp_strategies' },
])

const exchangeOptions = ref([
  { label: 'USA', value: 'usa' },
  { label: 'India', value: 'india' },
])

const assetDiversificationControlOptions = ref([
  { label: 'None', value: 'none' },
  { label: 'Level 1', value: 'L1' },
])

const chaosMonkeyPercentages = [
  { label: 'No Chaos - 0%', value: 0 },
  { label: 'Minimal Chaos - 5%', value: 5 },
  { label: 'Medium Chaos - 10%', value: 10 },
  { label: 'High Chaos - 15%', value: 15 },
]

const dataSampling = [
  { label: 'MM', value: 'MM' },
  { label: 'DW', value: 'DW' },
  { label: 'DM', value: 'DM' },
  { label: 'WW', value: 'WW' },
  { label: 'WM', value: 'WM' },
]

const selectedOptimizationType = ref(optimisationTypes.value[0])

const performances = ref([])
const allocations = ref([])
const metrics = ref({})
const closePrices = ref([])
const monthlyReturns = ref([])
const indicators = ref(query?.indicators || [])
const localState = ref({})

const maxLeverageOptions = ref([1, 2, 3])

const router = useRouter()

const state = ref({
  optimization_configuration: {
    resample_frequency: query?.resample_frequency || 'M',
    max_number_of_players: query?.max_number_of_players || 10,
    asset_diversification_control: query?.asset_diversification_control || 'L1',
    lifetime_risk_control: query?.lifetime_risk_control || 'no',
    trend_risk_control: query?.trend_risk_control || 'yes',
    player_type: query?.player_type || 'ticker',
  },
  optimization_service: {
    max_allocation_per_stock_in_pct:
      query?.max_allocation_per_stock_in_pct || 20,
    max_allocation_per_etf_in_pct: query?.max_allocation_per_etf_in_pct || 30,
    lookback_period: query?.lookback_period || 7,
    risk_control_periods: query?.risk_control_periods || 12,
    target_volatility: query?.target_volatility || 10,
    sharpe_threshold: query?.sharpe_threshold || 0,
    target_return: query?.target_return || 30,
    leverage: query?.leverage || 1,
    max_DD_Risk_per_position: query?.max_DD_Risk_per_position || 0.5,
    lifetime_risk_threshold: query?.lifetime_risk_threshold || 0.5,
    optimization_type: query?.optimization_type || 'MRP',
    start_date: query?.start_date || '2005-01-01',
    chaos_monkey_percentage: query?.chaos_monkey_percentage || 0,
    how_often_to_optimize: query?.how_often_to_optimize || 'M',
  },
  constraints: [],
  exchange: query?.exchange || 'usa',
})

provide('configuration', state)
provide('errors', errors)

const selectedDataSampling = computed(
  () =>
    state.value.optimization_configuration.resample_frequency
    + state.value.optimization_service.how_often_to_optimize,
)

const periodType = computed(() => {
  const playerType = localState.value.optimization_configuration.player_type
  const howOftenToOptimize
    = localState.value.optimization_service.how_often_to_optimize

  if (['ticker', 'c2_strategy'].includes(playerType)) {
    if (howOftenToOptimize == 'M') {
      return PeriodTypeCode.MONTHLY
    }
    return PeriodTypeCode.DAILY
  }
  if (playerType == 'strategy') {
    return PeriodTypeCode.MONTHLY
  }

  if (playerType == 'uxwp_strategies') {
    return PeriodTypeCode.MONTHLY
  }

  if (playerType == 'agent') {
    return PeriodTypeCode.DAILY
  }

  return undefined
})

const onChangeDataSampling = (dataSampling: string) => {
  state.value.optimization_configuration.resample_frequency = dataSampling[0]
  state.value.optimization_service.how_often_to_optimize = dataSampling[1]
}

const reset = () => {
  performances.value = []
  allocations.value = []
  metrics.value = {}
}

const onOptimize = async () => {
  errors.value = []
  processing.value = true
  reset()
  localState.value = state.value

  state.value.constraints = players.value
    .filter(player => player.id !== null)
    .map(player => ({
      id: player.id,
      label: player.label,
      type: player.type,
      min: player.min,
      max: player.max,
    }))

  const { data, error } = await usePost(OPTIMISER_URL, {
    ...unref(state),
  }, {
    key: 'optimiser',
  })

  if (error) {
    errors.value = error.data?.errors || []
    toast.add({ title: 'Failed to optimise', color: 'error' })
    processing.value = false
    return
  }

  const optimizationResult = data?.data

  allocations.value = optimizationResult?.weights
  metrics.value = optimizationResult?.metrics
  closePrices.value = optimizationResult?.close_price || []
  monthlyReturns.value = optimizationResult?.monthly_returns || []

  performances.value = optimizationResult?.performance?.map(
    player =>
      new Object({
        ...player,
        name: 'Portfolio',
        performances: {
          [periodType.value]: player?.performances,
        },
      }),
  )

  processing.value = false

  await router.push({ hash: '#results', query: route.query })
}

const players = ref([])

const addPlayer = () => {
  players.value.push({
    uuid: uuidv4(),
    id: null,
    label: null,
    type: null,
    min: null,
    max: null,
  })
}

const addPlayers = noOfPlayers =>
  [...Array(noOfPlayers).keys()].forEach(() => addPlayer())

const removePlayer = player =>
  players.value.splice(
    players.value.findIndex(p => p.uuid === player.uuid),
    1,
  )

const resetConstraints = (playerType) => {
  state.value.optimization_configuration.resample_frequency = 'M'
  state.value.optimization_service.how_often_to_optimize = 'M'
  state.value.optimization_service.lookback_period = 7
  state.value.optimization_service.risk_control_periods = 12
  state.value.optimization_service.chaos_monkey_percentage = 0
  state.value.optimization_service.leverage = 1
  state.value.optimization_service.target_return = 30
  state.value.optimization_configuration.trend_risk_control = 'yes'
  state.value.optimization_configuration.lifetime_risk_control = 'no'

  if (playerType == 'ticker') {
    state.value.optimization_configuration.asset_diversification_control = 'L1'
    state.value.optimization_service.start_date = '2005-01-01'
    state.value.optimization_service.sharpe_threshold = 0
    state.value.optimization_configuration.max_number_of_players = 10
    state.value.optimization_service.target_volatility = 10
  }

  if (playerType == 'strategy') {
    state.value.optimization_configuration.asset_diversification_control
      = 'none'
    state.value.optimization_service.start_date = '2007-01-01'
    state.value.optimization_service.sharpe_threshold = 0
    state.value.optimization_configuration.max_number_of_players = 10
    state.value.optimization_service.target_volatility = 10
  }

  if (playerType == 'agent') {
    state.value.optimization_service.target_volatility = '20'
    state.value.optimization_service.start_date = '2010-01-01'
    state.value.optimization_service.sharpe_threshold = 0.7
    state.value.optimization_configuration.max_number_of_players = 3
    state.value.optimization_service.leverage = 1
  }

  if (playerType == 'c2_strategy') {
    state.value.optimization_service.target_volatility = 20
    state.value.optimization_service.sharpe_threshold = 0.5
    state.value.optimization_service.target_return = 10
    state.value.optimization_configuration.max_number_of_players = 10
    state.value.optimization_service.start_date = '2018-01-01'
    state.value.optimization_configuration.asset_diversification_control
      = 'none'
  }

  if (playerType == 'uxwp_strategies') {
    state.value.optimization_configuration.asset_diversification_control
      = 'none'
    state.value.optimization_service.start_date = '2007-01-01'
    state.value.optimization_service.sharpe_threshold = 0
    state.value.optimization_configuration.max_number_of_players = 10
    state.value.optimization_service.target_volatility = 10
    state.value.optimization_configuration.lifetime_risk_control = 'yes'
  }
}

const onChangePreBuiltTeam = (selectedPlayers) => {
  reset()
  if (
    ['strategy', 'uxwp_strategies'].includes(query?.player_type)
    && !isQueryConstraintsLoaded.value
  ) {
    isQueryConstraintsLoaded.value = true
  }
  else {
    resetConstraints(state.value.optimization_configuration.player_type)
  }
  players.value = selectedPlayers
}

const onChangePlayerType = (playerType) => {
  state.value.exchange = exchangeOptions.value[0].value
  reset()
  resetConstraints(playerType)
  players.value = []
  addPlayers(5)
}

const onPlayerChanges = (player, constraints) => {
  reset()
  player.min = constraints.min
  player.max = constraints.max
}

const onChangeConstraints = (constraints) => {
  if ('target_volatility' in constraints) {
    state.value.optimization_service.target_volatility
      = constraints.target_volatility
  }

  if ('max_number_of_players' in constraints) {
    state.value.optimization_configuration.max_number_of_players
      = constraints.max_number_of_players
  }

  if ('asset_diversification_control' in constraints) {
    state.value.optimization_configuration.asset_diversification_control
      = constraints.asset_diversification_control
  }

  if ('lifetime_risk_control' in constraints) {
    state.value.optimization_configuration.lifetime_risk_control
      = constraints.lifetime_risk_control
  }

  if ('trend_risk_control' in constraints) {
    state.value.optimization_configuration.trend_risk_control
      = constraints.trend_risk_control
  }

  if ('how_often_to_optimize' in constraints) {
    state.value.optimization_service.how_often_to_optimize
      = constraints.how_often_to_optimize
  }

  if ('resample_frequency' in constraints) {
    state.value.optimization_configuration.resample_frequency
      = constraints.resample_frequency
  }

  if ('lookback_period' in constraints) {
    state.value.optimization_service.lookback_period
      = constraints.lookback_period
  }

  if ('start_date' in constraints) {
    state.value.optimization_service.start_date = constraints.start_date
  }

  if ('players_min' in constraints) {
    players.value = players.value.map((player) => {
      if (constraints.players_min[player.id])
        player.min = constraints.players_min[player.id]
      return player
    })
  }

  if ('players_max' in constraints) {
    players.value = players.value.map((player) => {
      if (
        constraints.players_max[player.id]
        || constraints.players_max[player.id] == 0
      )
        player.max = constraints.players_max[player.id]
      return player
    })
  }
}

const getTableData = (dataList: object[]) => {
  const tableHeader = []
  const tableData = []

  dataList.forEach((data, colIndex) => {
    if (colIndex === 0) {
      tableHeader.push({ value: 'Date' })
    }
    tableHeader.push({ value: data.name })

    data.performances.map((performance, rowIndex) => {
      if (colIndex === 0) {
        tableData.push([
          { value: performance.date },
          { value: performance.performance },
        ])
        return
      }
      tableData[rowIndex][colIndex + 1] = { value: performance.performance }
    })
  })

  tableData.unshift(tableHeader)
  return tableData
}

const onDownload = async () => {
  const performanceTableData = getTableData(
    performances.value.map(
      performance =>
        new Object({
          ...performance,
          performances: performance.performances[periodType.value],
        }),
    ),
  )
  const allocationTableData = getTableData(allocations.value)

  await writeXlsxFile([performanceTableData, allocationTableData], {
    sheets: ['Performance', 'Allocation'],
    fileName: 'Darwin_v3.0_report.xlsx',
  })
}

const playerIds = computed(() => {
  if (state.value.optimization_configuration.player_type == 'agent') {
    return players.value.map(
      player =>
        new Object({
          id: player.id,
          label: player.label,
        }),
    )
  }
  return undefined
})

onMounted(() => {
  if (
    query?.players
    && ['ticker', 'agent', 'uxwp_strategies'].includes(query?.player_type)
  ) {
    const queryPlayers = query?.players.toString().split('|')

    queryPlayers.forEach((player) => {
      if (
        !['ticker', 'agent', 'uxwp_strategies'].includes(query?.player_type)
      ) {
        return
      }

      players.value.push({
        uuid: uuidv4(),
        id: player.split(',')[0],
        label: player.split(',')[0],
        type: player.split(',')[3] || 'ticker',
        min: player.split(',')[1] || 0,
        max: player.split(',')[2] || 30,
      })
    })
  }
  addPlayers(5)
})
</script>

<template>
  <div class="container text-sm">
    <div class="mt-4 space-y-4">
      <div class="flex items-center space-x-4">
        <UIcon
          name="i-lucide-cpu"
          class="text-5xl text-secondary-500"
        />
        <h1 class="text-2xl font-bold text-slate-700">
          Introducing Darwin
        </h1>
      </div>

      <ExpandableTextView>
        <div>
          <strong class="text-slate-700">
            All Stocks will go bankrupt, and all stock picking strategies will
            fail…
          </strong>
          <p>
            That is the going in assumption behind Darwin, our AI model for
            portfolio management. This assumption implies a mathematical model
            that manages to risk. As a by-product of managing risk, can you
            achieve higher returns than the S&P 500? Darwin strives to do this
            via an “evolutionary” approach where assets compete for allocation
            in a portfolio, akin to players vying for selection in a sports
            team. However, once assets are included in the portfolio, they work
            together to achieve the goal of winning. By increasing allocation to
            better performing players and reducing allocation to weaker players,
            Darwin is designed to reward consistency and prioritize lower
            risk-taking in pursuit of returns.
          </p>
        </div>

        <div class="mt-4">
          <strong class="text-slate-700">
            Blind-folded Chimp picking stocks beating the S&P 100…
          </strong>
          <p>
            Darwin can manage a portfolio of “stocks” or “strategies”. Try out
            our “blind-folded chimp” portfolio below, where Darwin manages a
            portfolio consisting of randomly selected stocks from the S&P 100
            and Nasdaq 100.
          </p>
        </div>
      </ExpandableTextView>
    </div>

    <form
      class="mt-12"
      @submit.prevent=""
    >
      <div class="">
        <div class="flex items-center justify-between lg:w-1/2 lg:pr-8">
          <label class="font-bold text-slate-700">Engine</label>
          <SelectField
            v-model="selectedOptimizationType"
            :options="optimisationTypes"
            placeholder="Select Mode"
            object
            :can-clear="false"
            field-key="mode"
            option-label="name"
            value-prop="code"
            class="w-40 lg:w-48"
          />
        </div>

        <div
          v-if="selectedOptimizationType"
          class="mt-4 text-slate-500"
        >
          {{ selectedOptimizationType.description }}
        </div>
      </div>

      <div class="mt-4">
        <div class="flex items-center justify-between lg:w-1/2 lg:pr-8">
          <label class="font-bold text-slate-700">Player Type</label>
          <SelectField
            v-model="state.optimization_configuration.player_type"
            :can-clear="false"
            :options="typeOfPlayers"
            class="w-40 lg:w-48"
            @change="onChangePlayerType"
          />
        </div>
        <div class="mt-4 text-slate-500">
          <div v-if="state.optimization_configuration.player_type === 'ticker'">
            In this particular context, we're demonstrating how Darwin can be
            used to determine allocation among individual stocks, rather than
            strategies. Each stock competes with other stocks for allocation
            within the portfolio.
          </div>
          <div
            v-if="state.optimization_configuration.player_type === 'strategy'"
          >
            In this particular context, we're demonstrating how Darwin can be
            used to determine allocation among several strategies. See this
            <NuxtLink
              to="/strategies"
              class="text-blue-500 underline"
            >link</NuxtLink>
            for a list of our strategies. Some of the strategies are generated
            by manual traders and independent quants; while others are generated
            by our own AI platform.
          </div>
          <div v-if="state.optimization_configuration.player_type === 'agent'">
            <p>
              In this context, Darwin is used to determine allocation between
              different agents. Each agent is an AI agent that trades in stocks
              using a Markovian model. Veteran and new agents compete for
              allocation within a strategy. We have over 20K+ agents that
              compete with each other for allocation. The current mathematical
              model assumes a EOD execution. Executing the trades the next day
              will have a performance degradation by a factor of around 0.8-0.9.
            </p>
            <p class="mt-2">
              Given the number of agents, processing may take up to 5 minutes to
              run. Please be patient.
            </p>
          </div>
        </div>
      </div>

      <div
        v-if="state.optimization_configuration.player_type === 'ticker'"
        class="mt-4 flex items-center justify-between lg:w-1/2 lg:pr-8"
      >
        <div class="flex">
          <label class="font-bold text-slate-700">Exchange</label>
        </div>
        <SelectField
          v-model="state.exchange"
          :can-clear="false"
          field-key="exchange"
          :options="exchangeOptions"
          class="w-32 lg:w-48"
        />
      </div>

      <div
        v-if="state.optimization_configuration.player_type === 'ticker'"
        class="mt-8 flex items-center justify-between lg:w-1/2 lg:pr-8"
      >
        <ToolTip>
          <template #label>
            <label class="font-bold text-slate-700">
              Asset Diversification Control
            </label>
          </template>

          <p>A team is made of players who can complement each other.</p>

          <p class="mt-2">
            <strong>Level 1</strong> diversification control adds a few
            non-correlated assets to the portfolio including bonds, gold,
            commodities, US dollar and crypto among others.
          </p>
        </ToolTip>
        <SelectField
          v-model="
            state.optimization_configuration.asset_diversification_control
          "
          :can-clear="false"
          field-key="asset_diversification_control"
          :options="assetDiversificationControlOptions"
          class="w-32 lg:w-48"
        />
      </div>

      <div
        v-if="state.optimization_configuration.player_type !== 'agent'"
        class="mt-8 flex items-center justify-between lg:w-1/2 lg:pr-8"
      >
        <ToolTip>
          <template #label>
            <label class="font-bold text-slate-700">Maximum Leverage</label>
          </template>
          This field allows you to specify the maximum leverage you can use in
          the portfolio. Since Darwin is risk-based, it is the equivalent of
          putting more money in the markets when the risk is low. Default
          leverage of 1 assumes that you are not using any additional leverage.
        </ToolTip>

        <SelectField
          v-model="state.optimization_service.leverage"
          field-key="leverage"
          :can-clear="false"
          :value="state.optimization_service.leverage"
          :options="maxLeverageOptions"
          class="w-32 lg:w-48"
        />
      </div>

      <UButton
        color="info"
        trailing-icon="i-lucide-chevron-down"
        variant="link"
        class="mt-8"
        @click="showAdvancedOptions = !showAdvancedOptions"
      >
        {{ showAdvancedOptions ? 'Hide' : 'Show' }} advanced options
      </UButton>

      <div v-show="showAdvancedOptions">
        <div class="mt-8 mb-6 border-b pb-1">
          <label class="text-xs uppercase text-gray-500"> Parameters: </label>
        </div>

        <div
          class="mt-4 flex flex-col space-y-4 lg:flex-row lg:space-y-0 lg:space-x-12"
        >
          <div class="flex items-center justify-between lg:w-1/2">
            <ToolTip>
              <template #label>
                <label class="font-bold text-slate-700">
                  Volatility Factor %
                </label>
              </template>
              <div class="space-y-4">
                <p>
                  This is used by Darwin as a measure of the consistency of the
                  players and teams.
                </p>
                <p>Higher volatility = Less consistent.</p>
                <p>
                  Lack of consistency of the players is addressed by reducing
                  the amount of exposure to the player. Lack of consistency by
                  the entire team is addressed by increasing cash in the
                  portfolio.
                </p>
              </div>

              <p class="mt-4 text-slate-500">
                Default value: 10%
              </p>
            </ToolTip>

            <InputField
              v-model="state.optimization_service.target_volatility"
              type="number"
              field-key="target_volatility"
              :value="state.optimization_service.target_volatility"
              class="w-32 lg:w-48"
            />
          </div>

          <div
            v-if="selectedOptimizationType?.code === 'ERN'"
            class="flex items-center justify-between lg:w-1/2"
          >
            <ToolTip>
              <template #label>
                <label class="font-bold text-slate-700">Target Return %</label>
              </template>
              -
            </ToolTip>

            <InputField
              v-model="state.optimization_service.target_return"
              type="number"
              field-key="target_return"
              :value="state.optimization_service.target_return"
              class="w-32 lg:w-48"
            />
          </div>
          <div
            v-else
            class="flex items-center justify-between lg:w-1/2"
          >
            <ToolTip>
              <template #label>
                <label class="font-bold text-slate-700">Sharpe Threshold</label>
              </template>
              <p>
                This represents the "modified" Sharpe threshold below which the
                players are not considered for the portfolio
              </p>
            </ToolTip>

            <InputField
              v-model="state.optimization_service.sharpe_threshold"
              type="number"
              field-key="sharpe_threshold"
              step="0.1"
              :value="state.optimization_service.sharpe_threshold"
              class="w-32 lg:w-48"
            />
          </div>
        </div>

        <div
          class="mt-4 flex flex-col space-y-4 lg:flex-row lg:space-y-0 lg:space-x-12"
        >
          <div class="flex items-center justify-between lg:w-1/2">
            <ToolTip>
              <template #label>
                <label class="font-bold text-slate-700">Control Periods</label>
              </template>
              Represents periods that are taken into account for performance and
              risk computations.
            </ToolTip>

            <div class="flex space-x-4 lg:space-x-8">
              <InputField
                v-model="state.optimization_service.lookback_period"
                type="number"
                field-key="look_back_period"
                class="w-14 lg:w-20"
                min="3"
                max="12"
              />
              <InputField
                v-model="state.optimization_service.risk_control_periods"
                type="number"
                field-key="risk_control_periods"
                class="w-14 lg:w-20"
              />
            </div>
          </div>

          <div class="flex items-center justify-between lg:w-1/2">
            <ToolTip>
              <template #label>
                <label class="font-bold text-slate-700">
                  Max number of players
                </label>
              </template>
              This determines the size of the portfolio in terms of number of
              players. A higher number provides higher diversification but for
              smaller accounts, it impacts the number of actual positions you
              can hold because of rounding-down.

              <p class="mt-4 text-slate-500">
                Default value: 10 players
              </p>
            </ToolTip>

            <InputField
              v-model="state.optimization_configuration.max_number_of_players"
              type="number"
              field-key="max_number_of_players"
              class="w-32 lg:w-48"
            />
          </div>
        </div>

        <div
          class="mt-4 flex flex-col space-y-4 lg:flex-row lg:space-y-0 lg:space-x-12"
        >
          <div class="flex items-center justify-between lg:w-1/2">
            <label class="font-bold text-slate-700">Start Date</label>
            <InputField
              v-model="state.optimization_service.start_date"
              type="date"
              field-key="start_date"
              class="w-32 bg-white lg:w-48"
            />
          </div>

          <div class="flex items-center justify-between lg:w-1/2">
            <ToolTip>
              <template #label>
                <label class="font-bold text-slate-700">
                  Chaos Monkey Percentage
                </label>
              </template>
              Invoking the chaos monkey will randomly change the players
              performance from positive returns to negative returns. The idea is
              to check the model for resiliency to accommodate random events.
              Percentage specified here indicates the percentage of positive
              returns to be changed to negative.

              <p class="mt-4 text-slate-500">
                Default value: 0
              </p>
            </ToolTip>

            <SelectField
              v-model="state.optimization_service.chaos_monkey_percentage"
              type="number"
              :can-clear="false"
              field-key="chaos_monkey_percentage"
              :value="state.optimization_service.chaos_monkey_percentage"
              :options="chaosMonkeyPercentages"
              class="w-32 lg:w-48"
            />
          </div>
        </div>

        <div
          class="mt-4 flex flex-col space-y-4 lg:flex-row lg:space-y-0 lg:space-x-12"
        >
          <div class="flex items-center justify-between lg:w-1/2">
            <label class="font-bold text-slate-700">Data Sampling</label>

            <SelectField
              :can-clear="false"
              field-key="data_sampling"
              :value="selectedDataSampling"
              :options="dataSampling"
              class="w-32 lg:w-48"
              @change="onChangeDataSampling"
            />
          </div>
          <div class="flex items-center justify-between lg:w-1/2" />
        </div>

        <div class="mt-8 mb-6 border-b pb-1">
          <label class="text-xs uppercase text-gray-500">Risk Controls:</label>
        </div>

        <div
          class="mt-4 flex flex-col space-y-4 lg:flex-row lg:space-y-0 lg:space-x-12"
        >
          <div class="flex items-center justify-between lg:w-1/2">
            <ToolTip>
              <template #label>
                <label class="font-bold text-slate-700">
                  Lifetime Risk Control
                </label>
              </template>
              Consider this as a way of managing the recruitment and retirement
              of players. Players that were doing well in the past but now are
              not performing will be gradually reduced before being finally
              eliminated from the team.
            </ToolTip>

            <SelectField
              v-model="state.optimization_configuration.lifetime_risk_control"
              :can-clear="false"
              field-key="lifetime_risk_control"
              :options="booleanOptions"
              class="w-32 lg:w-48"
            />
          </div>
          <div class="flex items-center justify-between lg:w-1/2">
            <ToolTip>
              <template #label>
                <label class="font-bold text-slate-700">
                  Trend Risk Control
                </label>
              </template>
              Is the player in-form or out-of-form? This control is used to
              manage the "field" time of players based on how well they have
              been performing in the recent past.
            </ToolTip>

            <SelectField
              v-model="state.optimization_configuration.trend_risk_control"
              field-key="trend_risk_control"
              :can-clear="false"
              :options="booleanOptions"
              class="w-32 lg:w-48"
            />
          </div>
        </div>
      </div>
    </form>

    <UxWealthPreBuiltTeamSelector
      v-if="state.optimization_configuration.player_type == 'uxwp_strategies'"
      class="mt-8"
      :player-type="state.optimization_configuration.player_type"
      :exchange="state.exchange"
      :is-query-constraints-loaded="isQueryConstraintsLoaded"
      @players="onChangePreBuiltTeam"
      @constraints="onChangeConstraints"
      @optimize="onOptimize"
    />

    <PreBuiltTeamSelector
      v-else
      class="mt-8"
      :player-type="state.optimization_configuration.player_type"
      :exchange="state.exchange"
      :is-query-constraints-loaded="isQueryConstraintsLoaded"
      @players="onChangePreBuiltTeam"
      @constraints="onChangeConstraints"
      @optimize="onOptimize"
    />

    <div class="overflow-auto py-2 px-1">
      <table
        class="mt-4 table w-full table-auto rounded-lg bg-white shadow-md ring-1 ring-gray-200"
      >
        <thead>
          <tr class="bg-gray-50 text-xs text-gray-700">
            <th class="p-2 text-left">
              Player
            </th>
            <th class="p-2 text-right">
              Min %
            </th>
            <th class="p-2 text-right">
              Max %
            </th>
          </tr>
        </thead>
        <tbody class="text-sm text-gray-700">
          <tr
            v-for="player in players"
            :key="player.uuid"
          >
            <PlayerListItem
              :player="player"
              :player-type="state.optimization_configuration.player_type"
              :country="state.exchange"
              @update:player="onPlayerChanges(player, $event)"
              @clear="removePlayer"
            />
          </tr>
        </tbody>
      </table>
    </div>

    <!-- DO NOT REMOVE -->
    <div id="results" />

    <div class="mt-8 flex items-center justify-between">
      <UButton
        icon="i-lucide-plus"
        variant="soft"
        color="neutral"
        label="Add Player"
        @click="addPlayers(5)"
      />
      <SubmitButton
        :disabled="players.length === 0"
        :loading="processing"
        class="w-32 py-3"
        @click="onOptimize"
      >
        Optimize
      </SubmitButton>
    </div>

    <DarwinLoadingModal v-model:open="processing" />

    <div
      v-if="!processing && performances.length > 0"
      id="graphs"
      class="mt-8"
    >
      <Tabs>
        <TabItem title="Performance">
          <PerformanceChart
            :highlight-entity="performances[0]"
            hide-period-type-selector
            :default-period-type="periodType"
            allow-add-indicator
            @update:indicators="indicators = $event"
          >
            <template #additional>
              <button
                class="ml-8"
                @click="onDownload()"
              >
                <UIcon
                  name="i-lucide-download"
                  class="self-center text-slate-700 transition-all duration-300 hover:text-blue-600"
                />
              </button>
            </template>
          </PerformanceChart>
        </TabItem>

        <TabItem title="Allocations">
          <Chart
            :entities="allocations"
            chart-type="bar"
            allow-filter
            stacked
            fill
            :plug-ins="{
              tooltip: {
                filter: function (tooltipItem) {
                  if (tooltipItem.raw.y === 0) {
                    return false
                  }
                  else {
                    return true
                  }
                },
                callbacks: {
                  label: function (tooltipItem) {
                    return `${tooltipItem.dataset.label}: ${Number(
                      tooltipItem.raw.y,
                    ).toFixed(1)}`
                  },
                },
              },
            }"
          >
            <template #additional>
              <button
                class="ml-8"
                @click="onDownload()"
              >
                <UIcon
                  name="i-lucide-download"
                  class="self-center text-slate-700 transition-all duration-300 hover:text-blue-600"
                />
              </button>
            </template>
          </Chart>
        </TabItem>

        <TabItem title="Monthly Returns">
          <PerformanceTable :performances="monthlyReturns" />
        </TabItem>
      </Tabs>

      <div class="text-center">
        <ShareDarwinPageLink
          :parameters="state"
          :players="players"
          :indicators="indicators"
        />
      </div>
    </div>

    <p class="mt-8">
      It's important to note that all portfolio management, whether manual or
      AI-driven, carries inherent risks, and past performance is not necessarily
      indicative of future results. Also the draw-downs indicated are calculated
      on a monthly basis. Daily draw-down would typically be higher.
    </p>
  </div>
</template>
