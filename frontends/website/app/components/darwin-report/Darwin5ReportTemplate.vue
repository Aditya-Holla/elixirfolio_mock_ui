<script setup lang="ts">
const props = withDefaults(defineProps<{
  optimizationId: string
  resultMode?: boolean
}>(), {
  resultMode: false,
})

const title = defineModel('title', { type: String })
const isLoading = defineModel('isLoading', { type: Boolean })

const state = ref({ exchange: 'usa', players: [], configuration: {} })

const route = useRoute()
const { isSmall } = useScreenBreakPoints()
const query = route.query

const description = { time: 1770194409752, blocks: [{ id: 'wkzroFMH9X', type: 'paragraph', data: { text: 'Imagine an adaptive investment model, similar to a championship team. Darwin is a rules-based analytical system built on the idea that emphasizing measured risk characteristics can materially influence long-term outcomes. This evolutionary framework evaluates consistency across assets and historically resulted in changing model-generated weights over time under predefined rules.' } }, { id: 'f78VdT1MR2', type: 'paragraph', data: { text: 'In this framework, individual components—such as stocks or external strategies—are treated as “players.” Using historical and ongoing data, the system mechanically evaluates these components and computes relative weights within the model under simulated conditions. These components are compared against one another based on consistent, rules-driven criteria, similar to how players compete for roles on a team.' } }, { id: 'e0Bm_vorsU', type: 'paragraph', data: { text: '<b>Risk Characteristics and Diversification:</b>' } }, { id: 'OrPeZp6jgu', type: 'paragraph', data: { text: 'Rather than relying on any single component, the model illustrates how diversification across multiple inputs historically coincided with different risk and return profiles. The results shown highlight how this rules-based structure would have behaved across market environments, including periods where risk-adjusted performance differed from traditional benchmarks such as the S&amp;P 500.' } }], version: '2.31.0' }

const reportData = ref({
  prepared_for: String(query?.prepared_for || 'Financial Professionals only'),
  prepared_by: String(query?.prepared_by || 'myStockDNA'),
  share_link: '',
  created_on: new Date().toISOString().split('T')[0],
  advisor_note: String(query?.advisor_note || ''),
  description,
})

const indicators = ref([])
const isResultReady = ref(false)
const feeAndSlippage = ref(null)
const selectedRiskLevel = ref(query?.risk_level ? String(query.risk_level) : undefined)
const selectedRiskLevels = ref(query?.risk_level ? [String(query.risk_level)] : null)

const onLoadDarwinResult = async (optimizationID: string) => {
  isLoading.value = true

  try {
    const { data, error } = await useGet(`/optimize/darwin-v5`, {
      params: {
        optimization_id: optimizationID,
      },
      options: {
        key: `darwin-5-${Date.now()}`,
      },
    })

    if (error) {
      return
    }

    if (!data) {
      throw new Error('Failed to load darwin result.')
    }

    state.value = data?.darwin_state
    feeAndSlippage.value = state.value?.configuration?.risk_free_rate

    reportData.value.share_link = useDarwin5ShareLink(state.value, indicators.value)
    isResultReady.value = true
  }
  finally {
    isLoading.value = false
  }
}

const chartConfiguration = computed(() => ({
  staticPlot: isSmall.value,
}))

provide('configuration', state)
provide('errors', [])

onMounted(async () => {
  onLoadDarwinResult(props.optimizationId)
})
</script>

<template>
  <div v-if="isResultReady">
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
          >
            <template #additional_rows>
              <tr>
                <td class="info-label align-middle">
                  Risk Level:
                </td>
                <td class="info-value">
                  <span class="capitalize">{{ String(selectedRiskLevel).replaceAll('-', ' ') }}</span>
                </td>
              </tr>

              <tr>
                <td class="info-label align-middle">
                  <InputParameter
                    label="Fees & Slippage % Assumption:"
                  >
                    <template #toolTipMessage>
                      <p>
                        Use this setting to estimate how trading costs and advisory fees may impact returns.
                        Figures shown will adjust based on your selection. Actual costs vary by account, platform, and market.
                        Default is 0% (gross).
                      </p>
                      <p class="mt-2">
                        For illustration only — past performance is hypothetical and not a guarantee of future results.
                      </p>
                    </template>
                  </InputParameter>
                </td>
                <td class="info-value">
                  <span>{{ feeAndSlippage }}%</span>
                </td>
              </tr>
            </template>
          </InfoTable>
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
          <Darwin5PerformanceAnalysis
            v-model:indicators="indicators"
            v-model:risk-levels="selectedRiskLevels"
            class="mt-4"
            :optimization-id="optimizationId"
            :chart-configuration="chartConfiguration"
            disable-risk-level-selector
          />
        </template>
      </ReportPerformanceSection>

      <!-- Monthly Returns Section -->
      <ReportMonthlyReturnsSection class="print:break-after-page">
        <template #returns_table>
          <Darwin5MonthlyReturns
            v-model:risk-level="selectedRiskLevel"
            :optimization-id="optimizationId"
            auto-analyze
            disable-risk-level-selector
            :chart-configuration="chartConfiguration"
          />
        </template>
      </ReportMonthlyReturnsSection>

      <!-- Stress Test Section -->
      <ReportStressTestSection class="print:break-after-page">
        <template #stress_test_analysis>
          <Darwin5StressTestAnalysis
            v-model:loading="isLoading"
            v-model:risk-level="selectedRiskLevel"
            :optimization-id="optimizationId"
            :chart-configuration="chartConfiguration"
            auto-analyze
            disable-risk-level-selector
          />
        </template>
      </ReportStressTestSection>

      <!-- Fear & Greed Monthly Section -->
      <ReportFearGreedMonthlySection class="print:break-after-page">
        <template #fear_greed_analysis_monthly>
          <Darwin5FearGreedAnalysis
            v-model:risk-level="selectedRiskLevel"
            :optimization-id="optimizationId"
            auto-analyze
            disable-risk-level-selector
            :chart-configuration="chartConfiguration"
            disable-console
          />
        </template>
      </ReportFearGreedMonthlySection>

      <!-- Fear & Greed Yearly Section -->
      <ReportFearGreedYearlySection class="print:break-after-page">
        <template #fear_greed_analysis_yearly>
          <Darwin5FearGreedAnalysis
            v-model:risk-level="selectedRiskLevel"
            :optimization-id="optimizationId"
            auto-analyze
            disable-risk-level-selector
            :chart-configuration="chartConfiguration"
            default-sampling-frequency="Y"
            default-chart-type="timeline"
            disable-console
          />
        </template>
      </ReportFearGreedYearlySection>

      <!-- Players Section -->
      <ReportPlayersSection class="print:break-after-page">
        <template #players_table>
          <Darwin5PlayerPerformanceAnalysis
            v-model:indicators="indicators"
            v-model:risk-levels="selectedRiskLevels"
            class="mt-4"
            :optimization-id="optimizationId"
            :chart-configuration="chartConfiguration"
            disable-risk-level-selector
            hide-performance-chart
          />
        </template>
      </ReportPlayersSection>

      <!-- Player Contribution Section -->
      <ReportPlayerContributionSection class="print:break-after-page">
        <template #player_contribution>
          <Darwin5PlayerContribution
            v-model:risk-level="selectedRiskLevel"
            :optimization-id="optimizationId"
            auto-analyze
            disable-risk-level-selector
            :chart-configuration="chartConfiguration"
          />
        </template>
      </ReportPlayerContributionSection>

      <!-- Chaos Monkey Analysis Section -->
      <ReportChaosMonkeyAnalysisSection class="print:break-after-page">
        <template #chaos_monkey_analysis>
          <Darwin5ChaosMonkeyAnalysis
            v-model:loading="isLoading"
            v-model:risk-level="selectedRiskLevel"
            :optimization-id="optimizationId"
            :chart-configuration="chartConfiguration"
            auto-analyze
            disable-risk-level-selector
          />
        </template>
      </ReportChaosMonkeyAnalysisSection>

      <!-- Allocations Section -->
      <ReportAllocationsSection class="print:break-after-page">
        <template #allocation>
          <Darwin5AllocationAnalysis
            v-model:risk-level="selectedRiskLevel"
            :optimization-id="optimizationId"
            auto-analyze
            disable-risk-level-selector
            :chart-configuration="chartConfiguration"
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
