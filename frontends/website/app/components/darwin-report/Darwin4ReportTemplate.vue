<script setup lang="ts">
import { PeriodTypeCode } from '~/enums/PeriodTypeCode'

const props = withDefaults(defineProps<{
  optimizationId: string
  resultMode?: boolean
}>(), {
  resultMode: false,
})

const title = defineModel('title', { type: String })
const isLoading = defineModel('isLoading', { type: Boolean })
const configuration = ref({ exchange: 'usa', players: [], assets: [] })
provide('configuration', configuration)
provide('errors', [])

const toast = useToast()
const route = useRoute()
const query = route.query
const allocationKey = ref('')
const performanceKey = ref('')

const result = ref({
  performances: [],
  allocations: [],
  monthlyReturns: {},
  returns: [],
  metrics: {},
})

const periodMap = {
  D: PeriodTypeCode.DAILY,
  W: PeriodTypeCode.WEEKLY,
  M: PeriodTypeCode.MONTHLY,
  Q: PeriodTypeCode.QUARTERLY,
  Y: PeriodTypeCode.YEARLY,
}

const reportConfiguration = ref({
  performance_period: Number(query?.performance_period) || null,
  performance_period_type: periodMap[query?.performance_period_type] || PeriodTypeCode.MONTHLY,
  allocation_period: Number(query?.allocation_period) || null,
  fear_greed_sampling_yearly: query?.fear_greed_sampling_yearly || 'Y',
  fear_greed_sampling_monthly: query?.fear_greed_sampling_monthly || 'M',
  player_contribution_period: Number(query?.player_contribution_period) || 5,
  monthly_returns_period: Number(query?.monthly_returns_period) || null,
})

const description = { time: 1769872825411, blocks: [{ id: 'qAXhNvLZmd', type: 'paragraph', data: { text: 'Imagine an adaptive portfolio, like a championship team. Darwin, your AI investment coach is built on the radical idea that managing risk can potentially help achieve higher returns. This "evolutionary" approach rewards consistency, favoring consistent winners with increased allocation within the portfolio. Once selected, these \'players\' work together for the portfolio\'s success.' } }, { id: 'eEd8zC-pvr', type: 'paragraph', data: { text: 'Darwin can manage a portfolio of “players” that could be stocks or money-managers. By constantly analyzing data, Darwin allocates funds within the portfolio, but with a twist: the “players” compete for a spot on your portfolio\'s team, just like players vying for a starting position.' } }, { id: 'djcmPU4HS9', type: 'paragraph', data: { text: '<b>Reduced Risk, Consistent Returns:&nbsp;</b>Darwin isn\'t just about picking winners. It actively manages risk by diversifying across a team of collaborating players. This reduces reliance on any single "star player" and mitigates concentration risk. The goal? Consistent, risk-adjusted returns that strive to outperform traditional benchmarks like the S&amp;P 500 on the Sharpe ratio.' } }], version: '2.31.0' }

const reportData = ref({
  prepared_for: String(query?.prepared_for || 'Financial Advisors'),
  prepared_by: String(query?.prepared_by || 'myStockDNA'),
  share_link: '',
  created_on: new Date().toISOString().split('T')[0],
  advisor_note: String(query?.advisor_note || ''),
  description,
})

const reporting_key = ref(String(query?.reporting_key || ''))

const onChange = (key: string, event: string | number) => {
  if (key === 'performance_period_type') {
    Object.entries(periodMap).forEach(([key, value]) => {
      if (event === value) {
        event = key
      }
    })
  }
  reportConfiguration.value[key] = event
}

const setAllocations = async (allocations_url: string) => {
  isLoading.value = true
  let allocations = null

  if (allocations_url) {
    const { data } = await useGet(allocations_url)
    allocations = data
  }

  result.value.allocations = allocations || []
  allocationKey.value = Number(Math.random() * 100).toFixed(2)
  isLoading.value = false
}

const setPerformances = async (performances_url: string) => {
  isLoading.value = true
  let performances = null

  if (performances_url) {
    const { data } = await useGet(performances_url)
    performances = data
  }

  result.value.performances = performances || []
  performanceKey.value = Number(Math.random() * 100).toFixed(2)
  isLoading.value = false
}

const getOptimizerResult = async () => {
  isLoading.value = true

  const { data: _result, error } = await useGet('optimize', {
    options: {
      key: 'optimizer-result',
    },
    params: {
      optimization_id: props.optimizationId,
      reporting_key: reporting_key.value,
    },
  })

  if (error) {
    toast.add({ title: 'Something went wrong', color: 'error' })
    isLoading.value = false
    return
  }

  configuration.value = {
    ...configuration.value,
    ..._result?.darwin_state,
  }

  reportData.value.share_link = useDarwin4ShareLink(configuration.value)

  await setAllocations(_result?.weights_url)

  await setPerformances(_result?.performances_url)
  result.value.monthlyReturns = _result?.monthly_returns || {}

  isLoading.value = false
}

const allocationChartPlugIn = {
  legend: {
    display: true,
  },
}

onMounted(async () => {
  await getOptimizerResult()
})
</script>

<template>
  <div>
    <!-- Download Button Slot -->
    <div class="flex justify-end mb-4 print:hidden">
      <slot name="additional_option" />
    </div>

    <!-- Main Content Area -->
    <div>
      <!-- Introduction Section -->
      <ReportIntroductionSection class="print:break-after-page">
        <template #title>
          {{ title }}
        </template>
        <template #info_table>
          <InfoTable
            v-model:strategy-name="title"
            v-model:prepared-for="reportData.prepared_for"
            v-model:prepared-by="reportData.prepared_by"
            v-model:advisor-note="reportData.advisor_note"
            :share-link="reportData.share_link"
            :created-on="reportData.created_on"
          />
        </template>
        <template #description>
          <RichTextEditor
            v-model="reportData.description"
            :show-preview="reportData.description!=null"
            name="Description"
            field-key="description"
            class="mt-4 print:mt-0"
          />
        </template>
      </ReportIntroductionSection>

      <!-- Performance Section -->
      <ReportPerformanceSection class="print:break-after-page">
        <template #performance_chart>
          <DarwinMetricsTable :metrics="result.metrics" />
          <PerformanceChart
            id="performance_chart"
            :key="`performance-${performanceKey}`"
            :highlight-entity="result.performances[0]"
            :default-period="reportConfiguration.performance_period"
            :default-period-type="reportConfiguration.performance_period_type"
            @period-changed="onChange('performance_period', $event)"
            @period-type-changed="onChange('performance_period_type', $event)"
          />
        </template>
      </ReportPerformanceSection>

      <!-- Monthly Returns Section -->
      <ReportMonthlyReturnsSection class="print:break-after-page">
        <template #returns_table>
          <PerformanceTable
            id="performance_table"
            :default-period="reportConfiguration.monthly_returns_period"
            :performances="result.monthlyReturns"
            @period-changed="onChange('monthly_returns_period', $event)"
          />
        </template>
      </ReportMonthlyReturnsSection>

      <!-- Stress Test Section -->
      <ReportStressTestSection class="print:break-after-page">
        <template #stress_test_analysis>
          <PortfolioStressTest
            :optimization-id="optimizationId"
          />
        </template>
      </ReportStressTestSection>

      <!-- Fear & Greed Monthly Section -->
      <ReportFearGreedMonthlySection class="print:break-after-page">
        <template #fear_greed_analysis_monthly>
          <FearGreedAnalysis
            :optimization-id="optimizationId"
            :bypass-restriction="resultMode"
            auto-analyze
            is-disable-chart-type-selector
            :default-sampling-frequency="reportConfiguration.fear_greed_sampling_monthly"
            @sampling-frequency-changed="onChange('fear_greed_sampling_monthly', $event)"
          />
        </template>
      </ReportFearGreedMonthlySection>

      <!-- Fear & Greed Yearly Section -->
      <ReportFearGreedYearlySection class="print:break-after-page">
        <template #fear_greed_analysis_yearly>
          <FearGreedAnalysis
            :optimization-id="optimizationId"
            :bypass-restriction="resultMode"
            auto-analyze
            default-chart-type="timeline"
            is-disable-chart-type-selector
            :default-sampling-frequency="reportConfiguration.fear_greed_sampling_yearly"
            @sampling-frequency-changed="onChange('fear_greed_sampling_yearly', $event)"
          />
        </template>
      </ReportFearGreedYearlySection>

      <!-- Players Section -->
      <ReportPlayersSection class="print:break-after-page">
        <template #players_table>
          <PlayersTable :configuration="configuration" />
        </template>
      </ReportPlayersSection>

      <!-- Player Contribution Section -->
      <ReportPlayerContributionSection class="print:break-after-page">
        <template #player_contribution>
          <PlayerContribution
            :optimization-id="optimizationId"
            auto-analyze
            is-disable-analysis-type-selector
            :default-period="reportConfiguration.player_contribution_period"
            @period-changed="onChange('player_contribution_period', $event)"
          />
        </template>
      </ReportPlayerContributionSection>

      <!-- Allocations Section -->
      <ReportAllocationsSection class="print:break-after-page">
        <template #allocation>
          <Darwin4AllocationChart
            :key="`allocation-${allocationKey}`"
            :bypass-restriction="resultMode"
            :allocations="result.allocations"
            :plug-ins="allocationChartPlugIn"
            :default-period="reportConfiguration.allocation_period"
            @refresh="getOptimizerResult"
            @period-changed="onChange('allocation_period', $event)"
          />
        </template>
      </ReportAllocationsSection>

      <!-- Overview Section -->
      <ReportOverviewSection class="print:break-after-page" />

      <!-- Fine Print Section -->
      <ReportFinePrintSection />

      <!-- Report Footer (Screen only) -->
      <footer class="report-footer print:hidden">
        <span>{{ title }} | Source: MyStockDNA | Past performance is not indicative of future results</span>
      </footer>
    </div>
  </div>
</template>
