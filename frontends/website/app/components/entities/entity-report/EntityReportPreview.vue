<template>
  <div class="report-preview">
    <!-- Loading State -->
    <div
      v-if="pending"
      class="flex flex-col items-center justify-center min-h-[24rem]"
    >
      <div class="text-center">
        <UIcon
          name="i-lucide-loader-circle"
          class="animate-spin size-16 text-primary-500"
        />
        <p class="mt-4 text-slate-500 font-medium">
          Loading report data...
        </p>
      </div>
    </div>

    <!-- Report Content -->
    <div
      v-else-if="entity"
      :id="reportTemplateID"
    >
      <!-- Download Button (Outside report for screen only) -->
      <div class="flex justify-end mb-4 print:hidden">
        <UButton
          icon="i-lucide-download"
          size="sm"
          color="primary"
          variant="solid"
          label="Download PDF"
          :disabled="isComponentLoading || isDownloading"
          :loading="isDownloading"
          @click.stop="onGenerateReport"
        />
      </div>

      <!-- Main Content Area -->
      <div>
        <!-- Introduction Section -->
        <ReportIntroductionSection class="print:break-after-page">
          <template #title>
            <span>
              {{ reportData.entity_name || 'Report' }}
            </span>
          </template>
          <template #info_table>
            <InfoTable
              v-model:strategy-name="reportData.entity_name"
              v-model:prepared-for="reportData.prepared_for"
              v-model:prepared-by="reportData.prepared_by"
              v-model:advisor-note="reportData.advisor_note"
              :share-link="entityShareLink"
              :created-on="reportData.created_on"
            >
              <template #additional_rows>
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
                    <USelect
                      v-model="selectedSlippage"
                      :items="slippageOptions"
                      class="w-28 print:hidden"
                    />
                    <span class="hidden print:inline">{{ selectedSlippage }}%</span>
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

        <!-- Additional Section -->
        <slot
          name="additional-section"
        />

        <!-- Performance Section -->
        <ReportPerformanceSection
          v-if="_monthlyPerformances"
          class="print:break-after-page"
        >
          <template #performance_chart>
            <PerformanceChart
              :key="selectedSlippage"
              v-model:loading="isPerformanceChartLoading"
              :default-period="defaultPeriod * 12"
              hide-period-type-selector
              :highlight-entity="{
                type: entityType,
                performances: {
                  monthly: _monthlyPerformances,
                  daily: [],
                },
                ...entity,
              }"
            />
          </template>
        </ReportPerformanceSection>

        <!-- Monthly Outcomes Section -->
        <ReportMonthlyReturnsSection
          class="print:break-after-page"
        >
          <template #returns_table>
            <PerformanceTable
              v-if="monthlyReturns"
              id="monthlyReturns"
              :performances="monthlyReturns"
              :default-period="defaultPeriod"
            />
          </template>
        </ReportMonthlyReturnsSection>

        <!-- Fear & Greed Monthly Section -->
        <ReportFearGreedMonthlySection class="print:break-after-page">
          <template #fear_greed_analysis_monthly>
            <PlayerFearGreedAnalysis
              :id="entity.id"
              v-model:loading="isFearGreedAnalysisLoading"
              :account-type="entityType"
              :chart-configuration="{ staticPlot: true }"
              :slippage-percentage="selectedSlippage"
              auto-analyze
              disable-console
            />
          </template>
        </ReportFearGreedMonthlySection>

        <!-- Fear & Greed Yearly Section -->
        <ReportFearGreedYearlySection class="print:break-after-page">
          <template #fear_greed_analysis_yearly>
            <PlayerFearGreedAnalysis
              :id="entity.id"
              v-model:loading="isFearGreedAnalysisLoading"
              :account-type="entityType"
              :chart-configuration="{ staticPlot: true }"
              :slippage-percentage="selectedSlippage"
              default-sampling-frequency="Y"
              default-chart-type="timeline"
              auto-analyze
              disable-console
            />
          </template>
        </ReportFearGreedYearlySection>

        <!-- Live Darwin Portfolio Players -->
        <ReportPlayersSection
          v-if="entity?.darwin_portfolio_group?.live_darwin_portfolio?.players?.length"
          class="print:break-after-page"
        >
          <template #players_table>
            <DarwinPortfolioPlayers :players="entity.darwin_portfolio_group.live_darwin_portfolio.players" />
          </template>
        </ReportPlayersSection>

        <!-- Overview Section -->
        <ReportOverviewSection class="print:break-after-page" />

        <!-- Fine Print Section -->
        <ReportFinePrintSection />

        <!-- Report Footer (Screen) -->
        <footer class="report-footer bg-slate-700 px-8 py-4 text-xs text-slate-300 print:hidden">
          <span>{{ reportData.entity_name || 'Report' }} | Source: MyStockDNA | Past performance is not indicative of future results</span>
        </footer>
      </div>
    </div>

    <!-- No Data State -->
    <DataNotAvailableWarning v-else />

    <!-- Download Modal -->
    <UModal
      :open="isDownloading"
      title="Downloading Report"
      description="Please wait while your report is being prepared"
      :dismissible="false"
    >
      <template #content>
        <div class="flex flex-col items-center justify-center p-10">
          <UIcon
            name="i-lucide-file-text"
            class="size-12 text-info-800 mb-4"
          />
          <h3 class="text-xl font-bold text-slate-800">
            Generating Analysis Report
          </h3>
          <p class="mt-2 text-slate-500">
            Please wait while we prepare your PDF...
          </p>

          <UProgress
            animation="swing"
            class="mt-8 w-full max-w-xs"
            color="primary"
          />
        </div>
      </template>
    </UModal>
  </div>
</template>

<script setup lang="ts">
import PerformanceChart from '~/components/chart/PerformanceChart.vue'
import PerformanceTable from '~/components/performance-table/PerformanceTable.vue'
import DataNotAvailableWarning from '~/components/app/DataNotAvailableWarning.vue'

const props = withDefaults(defineProps<{
  entityId: string | number
  entityType: string
  partnerType?: string
  defaultPeriod?: number | null
  imgSrc?: string
}>(), {
  defaultPeriod: null,
})

const route = useRoute()
const { public: { REPORT_SERVER_SUBDOMAIN, MTE_BASE_URL } } = useRuntimeConfig()

const entityShareLink = computed(() => {
  const relativePath = route.fullPath.replace('/report', '')
  if (import.meta.client) {
    return `${window.location.origin}${relativePath}`
  }
  return relativePath
})
const toast = useToast()

const version = ref(null)
const reportTemplateID = 'report-result'
const isDownloading = ref(false)
const isFearGreedAnalysisLoading = ref(false)
const isPerformanceChartLoading = ref(true)

const slippageOptions = [
  { label: '0 %', value: 0 },
  { label: '0.25 %', value: 0.25 },
  { label: '0.5 %', value: 0.5 },
  { label: '0.75 %', value: 0.75 },
  { label: '1 %', value: 1 },
  { label: '1.25 %', value: 1.25 },
  { label: '1.5 %', value: 1.5 },
  { label: '1.75 %', value: 1.75 },
  { label: '2 %', value: 2 },
  { label: '2.25 %', value: 2.25 },
  { label: '2.5 %', value: 2.5 },
]
const selectedSlippage = ref(slippageOptions[0]?.value)

const getURL = (): string => {
  if (props.partnerType) {
    return `${MTE_BASE_URL}/partner-portfolios/${props.entityId}`
  }

  return `/entities/${props.entityId}`
}

const {
  data: entity,
  meta,
  pending,
} = useResource(getURL(), {
  params: { partner: props.partnerType, entity_type: props.entityType, include: 'darwinPortfolioGroup.portfolios.players.ticker' },
})

const isComponentLoading = computed(() => pending.value || isPerformanceChartLoading.value || isFearGreedAnalysisLoading.value)

const reportData = ref({
  prepared_for: 'Financial Advisors',
  prepared_by: 'myStockDNA',
  created_on: new Date().toISOString().split('T')[0],
  description: null,
  entity_name: null,
  advisor_note: null,
})

const getMonthlyReturnsURL = (): string => {
  let _accountPath = `${props.entityType}s`
  if (props.entityType === 'signal-account') {
    _accountPath = 'strategies'
  }

  return `${MTE_BASE_URL}/${_accountPath}/${props.entityId}/monthly-returns`
}

const { data: originalMonthlyReturns } = useResource(getMonthlyReturnsURL())

const isShowPositions = computed(() => {
  return meta.value?.is_position_accessible
})

const { data: monthlyPerformances } = useResource(
  `${MTE_BASE_URL}/performances`,
  {
    params: {
      id: props.entityId,
      type: props.entityType,
      period: 'monthly',
      version: version.value?.id,
    },
  },
)

const _monthlyPerformances = computed(() => {
  const _slippage = Number(selectedSlippage.value || 0)

  return monthlyPerformances.value?.map((monthlyPerformance: object) => ({
    ...monthlyPerformance,
    performance: Number(monthlyPerformance.performance) - (_slippage / 12),
  }))
})

const monthlyReturns = computed(() => {
  const _monthlyReturns: object = {}
  let previousYear: number = 0
  const returnTemplate = Array.from({ length: 12 }, (_, i) => ({ month: i + 1, year: '', performance: null }))

  const calculateAnnualReturns = (data: object, year: number) => {
    const annualPerformance = data[year]
      .reduce((accumulator: number, currentValue: object) => {
        return accumulator * (1 + (currentValue.performance / 100))
      }, 1)

    return {
      month: 'Annual',
      year,
      performance: (annualPerformance - 1) * 100,
    }
  }

  _monthlyPerformances.value?.forEach((monthlyPerformance: object, index: number) => {
    const date = String(monthlyPerformance.date).split('-')

    const year = Number(date[0])
    const month = Number(date[1])

    if (year != previousYear) {
      if (previousYear != 0) {
        _monthlyReturns[previousYear].push(calculateAnnualReturns(_monthlyReturns, previousYear))
      }
      _monthlyReturns[year] = structuredClone(returnTemplate)
      previousYear = year
    }

    if (year === previousYear) {
      let _originalMonthlyReturns = {}
      if (originalMonthlyReturns.value) {
        try {
          _originalMonthlyReturns = originalMonthlyReturns.value[year][month - 1]
        }
        catch {
          _originalMonthlyReturns = {}
        }
      }

      _monthlyReturns[year][month - 1] = {
        ..._originalMonthlyReturns,
        month,
        year,
        performance: Number(monthlyPerformance.performance),
      }

      if (index === _monthlyPerformances.value?.length - 1) {
        _monthlyReturns[year].push(calculateAnnualReturns(_monthlyReturns, year))
      }
    }
  })
  return _monthlyReturns
})

watch(entity, (_entity) => {
  reportData.value.entity_name = _entity?.alternate_name?.name || _entity?.name
  reportData.value.description = _entity?.description || null
  version.value = _entity?.current_monthly_performance_version
})

const showErrorToast = () => {
  toast.add({
    title: 'Error',
    description: 'Failed to generate report.',
    color: 'error',
  })
}

const onGenerateReport = async () => {
  isDownloading.value = true
  try {
    const { capture } = useCapturePageContent(reportTemplateID)

    const content = await capture()
    if (!content) {
      showErrorToast()
      return
    }

    const { data, error } = await usePost(`https://${REPORT_SERVER_SUBDOMAIN}/render-pdf`,
      {
        html: content.html,
        styles: content.styles,
        pageSettings: {
          format: 'A4',
          displayHeaderFooter: true,
          margin: { top: '0px', bottom: '30px', left: '0px', right: '0px' },
          headerTemplate: '<div></div>',
          footerTemplate: `
            <style>
              #footer { padding: 0 !important; }
            </style>

            <div style="width: 100%; font-size: 9px; padding: 10px 20px; background-color: #334155; color: #f8fafc; display: flex; justify-content: space-between; align-items: center; -webkit-print-color-adjust: exact; print-color-adjust: exact;">
              <span>${reportData.value.entity_name || 'Report'}  | Source: MyStockDNA | Past performance is not indicative of future results</span>
              <span>Page <span class="pageNumber"></span> of <span class="totalPages"></span></span>
            </div>
          `,
        },
      },
      {
        options: {
          key: 'render-pdf',
        },
      })

    if (data?.constructor === Blob) {
      const downloadURL = window.URL.createObjectURL(data)

      const link = document.createElement('a')
      link.style.display = 'none'
      link.href = downloadURL
      link.download = 'analysis_report.pdf'
      link.click()
      link.remove()

      window.URL.revokeObjectURL(downloadURL)
    }

    if (error) {
      showErrorToast()
      return
    }
  }
  catch {
    showErrorToast()
  }
  finally {
    isDownloading.value = false
  }
}
</script>

<style scoped>
/* Component-specific styles - common report styles are in @/assets/styles/report.css */
</style>
