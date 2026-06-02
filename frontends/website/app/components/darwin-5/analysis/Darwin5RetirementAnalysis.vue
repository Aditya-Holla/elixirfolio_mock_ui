<script setup lang="ts">
interface Props {
  optimizationId?: string | null
  playerId?: string | number | null
  playerType?: string | null
  autoAnalyze?: boolean
  bypassRestriction?: boolean
  chartConfiguration?: Record<string, unknown>
  managementFee?: number
}

const props = withDefaults(defineProps<Props>(), {
  optimizationId: null,
  playerId: null,
  playerType: null,
  autoAnalyze: false,
  bypassRestriction: false,
  chartConfiguration: () => ({}),
  managementFee: 0,
})

const isPlayerMode = computed(() => props.playerId !== null && props.playerId !== undefined)

const toast = useToast()
const isLoading = defineModel('loading', { type: Boolean, default: false })
const darwinState = inject('configuration')
const { selectedRiskLevelOptions } = useDarwin5ParameterOptions()

const riskLevelsOptions = ref(selectedRiskLevelOptions(darwinState?.value?.configuration?.risk_levels || []))
const riskLevel = ref(String(riskLevelsOptions.value[0]?.value || 'strategy'))

// Main params
const initialInvestment = ref(250000)
const annualContribution = ref(20000)
const years = ref(20)
const accountType = ref('taxDeferred')
const withdrawalAmount = ref(140000)
const withdrawalBasis = ref<'today' | 'future'>('today')

// Advanced params (stored as plain numbers; % values divided by 100 before sending)
const inflationRate = ref(3.5) // e.g. 3.5 means 3.5%
const managementFee = ref(props.managementFee)
watch(() => props.managementFee, (val) => {
  managementFee.value = val
  resetResult()
})
const returnPenalty = ref(0) // e.g. 2 means 2%
const replayPreset = ref('none')
const replayStartYear = ref(1)
const replayMode = ref('actual')
const isAdvancedOpen = ref(false)

const accountTypeOptions = [
  { label: 'Tax Deferred', value: 'taxDeferred' },
  { label: 'Taxable', value: 'taxable' },
]

const withdrawalBasisOptions = [
  { label: 'Today\'s $', value: 'today' },
  { label: 'Future $', value: 'future' },
]

// Spec G.3: inflation factor over the accumulation period
const accumInflFactor = computed(() => {
  if (inflationRate.value > 0 && years.value > 0) {
    return Math.pow(1 + inflationRate.value / 100, years.value)
  }
  return 1
})

// Nominal withdrawal the engine receives (always future $)
const nominalWithdrawal = computed(() =>
  withdrawalBasis.value === 'today'
    ? Math.round((withdrawalAmount.value || 0) * accumInflFactor.value)
    : (withdrawalAmount.value || 0),
)

// Spec G.5: today's-dollar equivalent shown as a hint when in future basis
const todayEquivalent = computed(() => {
  if (withdrawalBasis.value === 'future' && accumInflFactor.value > 1) {
    return Math.round((withdrawalAmount.value || 0) / accumInflFactor.value)
  }
  return null
})

const replayPresetOptions = [
  { label: 'None', value: 'none' },
  { label: 'Great Depression', value: 'great_depr' },
  { label: '1937 Crash', value: '1937' },
  { label: '1970\'s Crash', value: '1973' },
  { label: 'Black Monday 1987', value: 'black_mon' },
  { label: 'Dot-Com', value: 'dotcom' },
  { label: 'Global Financial Crisis', value: 'gfc' },
  { label: 'COVID Crash', value: 'covid' },
  { label: 'Rate Hike Crisis 2022', value: 'rate_hike_2022' },
]

const isReplayEnabled = computed(() => replayPreset.value !== 'none')

const isShowResult = ref(false)
const chartKey = ref<string | null>(null)
const analyticsBundle = ref<any>(null)
const retirementChartData = useRetirementChart(analyticsBundle)
const metrics = ref<RetirementProjection | null>(null)

const resetResult = () => {
  isShowResult.value = false
  analyticsBundle.value = null
  metrics.value = null
}

watch(riskLevel, () => resetResult())

watch(years, (newYears) => {
  if (replayStartYear.value >= newYears) {
    replayStartYear.value = 1
  }
  resetResult()
})

// GroupFieldSelector only updates the model — no change event — so watch explicitly
watch(replayStartYear, () => resetResult())
watch(replayMode, () => resetResult())
watch(withdrawalBasis, () => resetResult())

const fmt = (val: number) =>
  new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 }).format(val)

const fmtCompact = (val: number) => {
  const abs = Math.abs(val)
  const sign = val < 0 ? '-' : ''
  if (abs >= 1e9) return `${sign}$${(abs / 1e9).toFixed(2)}B`
  if (abs >= 1e6) return `${sign}$${(abs / 1e6).toFixed(2)}M`
  if (abs >= 1e3) return `${sign}$${(abs / 1e3).toFixed(1)}K`
  return `${sign}$${abs.toFixed(0)}`
}

const fmtPct = (val: number) => `${(val * 100).toFixed(2)}%`

const dollarAdvantage = computed(() =>
  metrics.value
    ? metrics.value.strategy.final_value - metrics.value.benchmark.final_value
    : null,
)

interface SummaryRow {
  _key: 'strategy' | 'benchmark'
  label: string
  effectiveReturn: string
  finalValue: string
  totalGrowth: string
  dollarAdv: string | null
  runway: string
  runwayDepleted: boolean
}

const summaryRows = computed<SummaryRow[]>(() => {
  if (!metrics.value) return []
  const m = metrics.value
  return [
    {
      _key: 'strategy',
      label: m.strategy.label,
      effectiveReturn: fmtPct(m.strategy.effective_return),
      finalValue: fmt(m.strategy.final_value),
      totalGrowth: fmt(m.strategy.final_value - m.strategy.total_contribution),
      dollarAdv: dollarAdvantage.value !== null ? fmt(dollarAdvantage.value) : null,
      runway: m.retirement.strategy_depleted ? `${m.retirement.strategy_runway_years} yrs` : '60+ yrs',
      runwayDepleted: m.retirement.strategy_depleted,
    },
    {
      _key: 'benchmark',
      label: m.benchmark.label,
      effectiveReturn: fmtPct(m.benchmark.effective_return),
      finalValue: fmt(m.benchmark.final_value),
      totalGrowth: fmt(m.benchmark.final_value - m.benchmark.total_contribution),
      dollarAdv: null,
      runway: m.retirement.benchmark_depleted ? `${m.retirement.benchmark_runway_years} yrs` : '60+ yrs',
      runwayDepleted: m.retirement.benchmark_depleted,
    },
  ]
})

const numericHeader = (label: string) => () => h('div', { class: 'text-right' }, label)

const summaryColumns = [
  {
    accessorKey: 'label',
    header: 'Name',
    cell: ({ row }: { row: { original: SummaryRow } }) => h(
      'div',
      { class: ['flex items-center gap-2 font-medium', row.original._key === 'strategy' ? 'text-blue-600' : 'text-gray-700'] },
      [
        h('span', { class: ['inline-block h-3 w-1 rounded-sm', row.original._key === 'strategy' ? 'bg-blue-500' : 'bg-gray-800'] }),
        row.original.label,
      ],
    ),
  },
  {
    accessorKey: 'effectiveReturn',
    header: numericHeader('Eff. Return'),
    cell: ({ row }: { row: { original: SummaryRow } }) => h('div', { class: 'text-right' }, row.original.effectiveReturn),
  },
  {
    accessorKey: 'finalValue',
    header: numericHeader('Final Value'),
    cell: ({ row }: { row: { original: SummaryRow } }) => h('div', { class: 'text-right' }, row.original.finalValue),
  },
  {
    accessorKey: 'totalGrowth',
    header: numericHeader('Total Growth'),
    cell: ({ row }: { row: { original: SummaryRow } }) => h('div', { class: 'text-right' }, row.original.totalGrowth),
  },
  {
    accessorKey: 'dollarAdv',
    header: numericHeader('Dollar Adv.'),
    cell: ({ row }: { row: { original: SummaryRow } }) => h(
      'div',
      { class: ['text-right font-semibold', row.original._key === 'strategy' ? 'text-blue-600' : 'text-gray-400'] },
      row.original.dollarAdv ?? '—',
    ),
  },
  {
    accessorKey: 'runway',
    header: numericHeader('Runway Yrs'),
    cell: ({ row }: { row: { original: SummaryRow } }) => h(
      'div',
      { class: ['text-right', row.original.runwayDepleted ? 'text-red-500' : 'text-green-600'] },
      row.original.runway,
    ),
  },
]

const isEmpty = (v: unknown) => v === null || v === undefined || v === ''

const validate = () => {
  const checks = [
    { label: 'Years', value: years.value },
    { label: 'Initial Investment', value: initialInvestment.value },
    { label: 'Annual Contribution', value: annualContribution.value },
    { label: 'Annual Withdrawal', value: withdrawalAmount.value },
    { label: 'Inflation Rate', value: inflationRate.value },
    { label: 'Management Fee', value: managementFee.value },
    { label: 'Return Penalty', value: returnPenalty.value },
  ]
  for (const { label, value } of checks) {
    if (isEmpty(value)) {
      toast.add({ title: `${label} is required`, color: 'error' })
      return false
    }
  }
  return true
}

const setCoordinates = async () => {
  if (!validate()) return
  resetResult()
  isLoading.value = true

  const sharedParams = {
    initial_investment: initialInvestment.value,
    annual_contribution: annualContribution.value,
    years: years.value,
    account_type: accountType.value,
    withdrawal_amount: nominalWithdrawal.value,
    inflation_rate: inflationRate.value / 100,
    management_fee: managementFee.value / 100,
    return_penalty: returnPenalty.value / 100,
    replay_preset: replayPreset.value,
    replay_start_year: replayStartYear.value,
    replay_mode: replayMode.value,
  }

  try {
    const { data, error } = isPlayerMode.value
      ? await usePost('/retirement-analysis', {
          player_id: props.playerId,
          player_type: props.playerType,
          ...sharedParams,
        })
      : await usePost('/optimize/darwin-v5/player-analysis', {
          optimization_id: props.optimizationId,
          analysis_type: 'retirement_analysis',
          risk_level: riskLevel.value,
          ...sharedParams,
        })

    if (error) {
      toast.add({ title: 'Something went wrong.', color: 'error' })
      return
    }

    const retirementData = data?.data

    analyticsBundle.value = retirementData?.analytics_data ?? null
    metrics.value = retirementData?.analytics_data ?? null

    chartKey.value = String(Number(Math.random() * 100).toFixed(2))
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
  <AuthenticationOverlay
    message="Please login to view retirement projection analysis."
    :bypass="bypassRestriction"
    @logged-in="setCoordinates"
  >
    <h3 class="text-base font-bold lg:text-lg">
      Retirement Projection (Hypothetical Analysis)
    </h3>
    <AnalysisConsole
      class="mt-4"
      :loading="isLoading"
      :show-result="isShowResult"
      @analyze="setCoordinates"
    >
      <template #params>
        <div class="flex w-full flex-wrap items-end gap-3">
          <!-- Main params -->
          <SelectField
            v-if="!isPlayerMode"
            v-model="riskLevel"
            label="Risk Level"
            class="text-xs lg:w-44"
            field-key="risk_level"
            :can-clear="false"
            :can-deselect="false"
            :options="riskLevelsOptions"
            @change="resetResult"
          />
          <SelectField
            v-model="accountType"
            label="Account Type"
            class="text-xs lg:w-40"
            field-key="account_type"
            :can-clear="false"
            :can-deselect="false"
            :options="accountTypeOptions"
            @change="resetResult"
          />
          <InputField
            v-model="initialInvestment"
            label="Initial ($)"
            field-key="initial_investment"
            type="number"
            min="0"
            step="1000"
            class="lg:w-36"
            required
          />
          <InputField
            v-model="years"
            label="Years"
            field-key="years"
            type="number"
            min="1"
            max="50"
            step="1"
            class="lg:w-24"
            required
          />
          <InputField
            v-model="annualContribution"
            label="Annual Contribution ($)"
            field-key="annual_contribution"
            type="number"
            min="0"
            step="1000"
            class="lg:w-36"
            required
          />
          <div class="flex flex-col gap-1">
            <InputField
              v-model="withdrawalAmount"
              label="Annual Withdrawal ($)"
              field-key="withdrawal_amount"
              type="number"
              min="0"
              step="1000"
              class="lg:w-40"
              required
            />
            <p
              v-if="todayEquivalent !== null"
              class="text-xs text-gray-400"
            >
              ≈ {{ fmt(todayEquivalent) }}/yr in today's $
            </p>
          </div>
          <GroupFieldSelector
            v-model="withdrawalBasis"
            :options="withdrawalBasisOptions"
            label="Withdrawal Basis"
            :disabled="isLoading"
          />

          <!-- Settings summary sentence -->
          <p class="w-full text-xs text-gray-400 leading-relaxed">
            Projecting a <span class="font-medium text-gray-600">{{ riskLevel }}</span>
            <span class="font-medium text-gray-600"> ({{ accountType === 'taxDeferred' ? 'Tax-Deferred' : 'Taxable' }})</span>
            portfolio starting at <span class="font-medium text-gray-600">{{ fmt(initialInvestment || 0) }}</span>
            with <span class="font-medium text-gray-600">{{ fmt(annualContribution || 0) }}/yr</span> contributions
            over <span class="font-medium text-gray-600">{{ years || 0 }} yrs</span>,
            withdrawing <span class="font-medium text-gray-600">{{ fmt(nominalWithdrawal) }}/yr</span> at retirement<template v-if="withdrawalBasis === 'today' && accumInflFactor > 1">
              ({{ fmt(withdrawalAmount || 0) }} in today's $)
            </template>.
            <template v-if="managementFee > 0 || inflationRate > 0 || returnPenalty > 0">
              Applying
              <template v-if="managementFee > 0">
                {{ managementFee }}% mgmt fee<template v-if="inflationRate > 0 || returnPenalty > 0">
                  ,
                </template>
              </template>
              <template v-if="inflationRate > 0">
                {{ inflationRate }}% inflation<template v-if="returnPenalty > 0">
                  ,
                </template>
              </template>
              <template v-if="returnPenalty > 0">
                {{ returnPenalty }}% return penalty
              </template>.
            </template>
            <template v-if="isReplayEnabled">
              Stress test: <span class="font-medium text-gray-600">{{ replayPresetOptions.find(o => o.value === replayPreset)?.label }}</span>
              starting at <span class="font-medium text-gray-600">yr {{ replayStartYear }}</span>.
              Data using actuals or modelled using up-capture and down-capture for historical periods.
            </template>
          </p>

          <!-- Advanced settings toggle -->
          <div class="w-full">
            <button
              type="button"
              class="flex items-center gap-1 text-xs text-gray-400 transition-colors hover:text-gray-600"
              @click="isAdvancedOpen = !isAdvancedOpen"
            >
              <UIcon
                :name="isAdvancedOpen ? 'i-lucide-chevron-up' : 'i-lucide-chevron-down'"
                class="text-sm"
              />
              Advanced Settings
            </button>

            <div
              v-show="isAdvancedOpen"
              class="mt-3 flex flex-wrap items-end gap-3 border-t border-gray-100 pt-3"
            >
              <InputField
                v-model="inflationRate"
                label="Inflation (% p.a.)"
                field-key="inflation_rate"
                type="number"
                min="0"
                max="20"
                step="0.5"
                class="lg:w-36"
                required
              />
              <InputField
                v-model="managementFee"
                label="Mgmt Fee (% p.a.)"
                field-key="management_fee"
                type="number"
                min="0"
                max="5"
                step="0.1"
                class="lg:w-36"
                required
              />
              <InputField
                v-model="returnPenalty"
                label="Return Penalty (%)"
                field-key="return_penalty"
                type="number"
                min="0"
                max="100"
                step="0.1"
                class="lg:w-36"
                required
              />

              <div class="hidden self-stretch w-px bg-gray-200 lg:block" />

              <SelectField
                v-model="replayPreset"
                label="Stress Test"
                class="text-xs lg:w-52"
                field-key="replay_preset"
                :can-clear="false"
                :can-deselect="false"
                :options="replayPresetOptions"
                @change="resetResult"
              />
              <template v-if="isReplayEnabled">
                <InputField
                  v-model.number="replayStartYear"
                  label="Starts At"
                  type="number"
                  :min="1"
                  :max="years - 1"
                  :disabled="isLoading"
                  class="w-20"
                />
              </template>
            </div>
          </div>
        </div>
      </template>

      <template #tooltip>
        <p>
          Projects how your selected portfolio strategy grows over an accumulation phase
          and how long it sustains withdrawals in retirement, compared to the benchmark.
          The benchmark is always fee-free and tax-deferred (idealised index-in-an-IRA baseline).
        </p>
        <p>
          <strong>Stress Test</strong> (Advanced) splices real historical bear-market returns
          into the projection. <em>Actual</em> uses the strategy's own monthly returns for
          that period. <em>Modeled</em> synthesises returns from up/down capture ratios.
        </p>
        <p>
          Management fee is applied to the strategy only. Inflation adjusts withdrawals
          annually for cost-of-living increases.
        </p>
      </template>

      <template #chart>
        <div id="retirement_chart">
          <!-- KPI stat cards -->
          <div
            v-if="metrics && dollarAdvantage !== null"
            class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-2"
          >
            <UCard>
              <p class="text-xs font-medium uppercase tracking-wider text-gray-400">
                Dollar Advantage
              </p>
              <p
                class="mt-1 text-3xl font-bold"
                :class="dollarAdvantage >= 0 ? 'text-blue-600' : 'text-red-500'"
              >
                {{ fmtCompact(dollarAdvantage) }}
              </p>
              <p class="mt-1 text-xs text-gray-400">
                vs. benchmark over {{ metrics.inputs.years }} yrs
              </p>
            </UCard>

            <UCard>
              <p class="text-xs font-medium uppercase tracking-wider text-gray-400">
                Retirement Runway Advantage
              </p>
              <p
                class="mt-1 text-3xl font-bold"
                :class="(metrics.retirement.runway_advantage_years ?? 0) >= 0 ? 'text-green-600' : 'text-red-500'"
              >
                {{ (metrics.retirement.runway_advantage_years ?? 0) >= 0 ? '+' : '' }}{{ metrics.retirement.runway_advantage_years }} yrs
              </p>
              <p class="mt-1 text-xs text-gray-400">
                <template v-if="metrics.retirement.both_sustain">
                  Capital gap in withdrawal-year equivalents
                </template>
                <template v-else>
                  Based on depletion simulation
                  <template v-if="metrics.retirement.inflation_rate > 0">
                    at {{ fmtPct(metrics.retirement.inflation_rate) }} inflation
                  </template>
                </template>
              </p>
            </UCard>
          </div>

          <!-- Summary table -->
          <UTable
            v-if="metrics"
            :data="summaryRows"
            :columns="summaryColumns"
            class="mb-3"
          />

          <!-- Disclaimer + replay badges -->
          <div
            v-if="metrics"
            class="mb-4 flex flex-wrap items-center justify-between gap-2"
          >
            <p class="text-xs text-gray-400">
              Returns shown in nominal terms. Annual withdrawal: {{ fmt(metrics.retirement.initial_annual_withdrawal) }}
              <template v-if="withdrawalBasis === 'today' && accumInflFactor > 1">
                ({{ fmt(withdrawalAmount || 0) }} in today's $)
              </template>.
              <template v-if="metrics.retirement.inflation_rate > 0">
                Withdrawals increase at {{ fmtPct(metrics.retirement.inflation_rate) }} p.a. for cost of living.
              </template>
            </p>

            <div
              v-if="metrics.replay?.period_label"
              class="flex flex-wrap gap-2"
            >
              <UBadge
                color="info"
                variant="subtle"
              >
                {{ metrics.replay.period_label }}
              </UBadge>
              <UBadge
                v-if="metrics.replay.mode_used"
                :color="metrics.replay.has_actual_data ? 'success' : 'warning'"
                variant="subtle"
              >
                {{ metrics.replay.mode_used === 'actual' ? 'Actual returns' : 'Modeled (capture ratios)' }}
              </UBadge>
              <UBadge
                v-if="metrics.replay.up_capture != null && metrics.replay.down_capture != null"
                color="neutral"
                variant="subtle"
              >
                Up {{ fmtPct(metrics.replay.up_capture) }} / Down {{ fmtPct(metrics.replay.down_capture) }}
              </UBadge>
            </div>
          </div>

          <PlotlyChart
            :key="`retirement-${chartKey}`"
            :data="retirementChartData.data"
            :layout="retirementChartData.layout"
            :config="chartConfiguration"
          />
        </div>
      </template>
    </AnalysisConsole>
  </AuthenticationOverlay>
</template>
