<template>
  <BreadcrumbLinks
    v-if="!disableBreadcrumbLinks"
    :links="links"
    class="mt-4"
  />
  <div
    v-if="pending"
    class="flex flex-col items-center justify-center py-16"
  >
    <UIcon
      name="i-lucide-loader-circle"
      class="animate-spin size-14 text-info"
    />
  </div>
  <div
    v-else-if="portfolio"
    class="mt-4"
  >
    <div
      v-if="!disableTitle"
      class="flex items-center space-x-4"
    >
      <img
        v-if="imgSrc"
        :src="imgSrc"
        class="h-8"
      >
      <UIcon
        v-else
        name="i-lucide-layout-grid"
        class="text-3xl text-secondary-500"
      />
      <h3 class="text-2xl font-bold">
        {{ portfolio.alternate_name?.name || portfolio.name }}
      </h3>
    </div>
    <ExpandableTextView
      v-if="portfolio?.description"
      is-collapse-only-mobile-view
    >
      <RichTextRenderer
        class="mt-4 text-sm"
        :content="portfolio.description"
      />
    </ExpandableTextView>

    <div class="mt-4 flex justify-end gap-4">
      <InputParameter
        label="Fees & Slippage %"
        class="lg:w-70"
      >
        <USelect
          v-model="selectedSlippage"
          :items="slippageOptions"
          class="w-24"
        />

        <template #toolTipMessage>
          <p>
            Use this setting to estimate how trading costs and advisory fees may impact returns.
            Figures shown will adjust based on your selection. Actual costs vary by account, platform, and market.
            Default is 0% (gross).
          </p>
          <p>
            For illustration only — past performance is hypothetical and not a guarantee of future results.
          </p>
        </template>
      </InputParameter>

      <slot name="additional_options" />
    </div>

    <Tabs
      v-if="portfolio"
      class="mt-4"
    >
      <TabItem title="Performance">
        <PerformanceChart
          v-if="_monthlyPerformances"
          :key="selectedSlippage"
          :default-period="defaultPeriod * 12"
          hide-period-type-selector
          :allow-add-indicator="allowPerformanceChartIndicators"
          :highlight-entity="{
            type: 'portfolio',
            performances: {
              monthly: _monthlyPerformances,
              daily: [],
            },
            ...portfolio,
          }"
        />
      </TabItem>

      <TabItem title="Monthly Returns">
        <div>
          <span class="flex justify-end text-xs">Updated daily at 9 PM EST</span>
          <PerformanceTable
            v-if="monthlyReturns"
            class="mt-4"
            :performances="monthlyReturns"
            :default-period="defaultPeriod"
          />
          <slot name="monthly-returns-disclosure" />
        </div>
      </TabItem>

      <TabItem title="Fear & Greed">
        <PlayerFearGreedAnalysis
          :id="portfolio.id"
          :account-type="accountType"
          :chart-configuration="chartConfiguration"
          :slippage-percentage="selectedSlippage"
        />
      </TabItem>

      <TabItem title="Retirement">
        <Darwin5RetirementAnalysis
          :player-id="portfolio.id"
          :player-type="accountType"
          :chart-configuration="chartConfiguration"
          :management-fee="selectedSlippage"
        />
      </TabItem>

      <TabItem
        v-if="!disablePositions"
        title="Allocations"
      >
        <AuthenticationOverlay
          message="Please login to view positions"
          @logged-in="refresh"
        >
          <RestrictedContentOverlay
            :is-restricted="!isShowPositions"
          >
            <EntityAllocationCompare
              :players="[{ player_id: portfolioId, player_type: accountType }]"
              disable-group-selector
              default-pivoted
            />
            <template #message>
              <p>
                You don't have access to view positions.
              </p>
              <p>
                To gain access to the positions, please contact us <a
                  href="mailto:tellmemore@mystockdna.com"
                  class="font-bold"
                >tellmemore@mystockdna.com</a>
              </p>
            </template>
          </RestrictedContentOverlay>
        </AuthenticationOverlay>
      </TabItem>

      <TabItem title="Research">
        <RichTextRenderer
          v-if="portfolio.research"
          :content="portfolio.research"
          class="text-sm"
        />
        <div
          v-else
          class="py-8 text-center text-slate-500"
        >
          No research data added yet.
        </div>
      </TabItem>
    </Tabs>
  </div>
  <DataNotAvailableWarning v-else />
</template>

<script setup lang="ts">
import Tabs from '~/components/app/ui/tabs/Tabs.vue'
import TabItem from '~/components/app/ui/tabs/TabItem.vue'
import BreadcrumbLinks from '~/components/app/ui/BreadcrumbLinks.vue'
import PerformanceChart from '~/components/chart/PerformanceChart.vue'
import PerformanceTable from '~/components/performance-table/PerformanceTable.vue'
import DataNotAvailableWarning from '~/components/app/DataNotAvailableWarning.vue'
import ExpandableTextView from '~/components/app/ui/ExpandableTextView.vue'

const props = withDefaults(defineProps<{
  portfolioId: string | number
  indexPageLink: object
  partnerType?: string
  entityType?: string
  accountType?: string
  defaultPeriod?: number | null
  imgSrc?: string
  disablePositions?: boolean
  disableTitle?: boolean
  disableBreadcrumbLinks?: boolean
  allowPerformanceChartIndicators?: boolean
}>(), {
  defaultPeriod: null,
  accountType: 'portfolio',
  disableTitle: false,
  disablePositions: false,
  disableBreadcrumbLinks: false,
  allowPerformanceChartIndicators: false,
})

const runtimeConfig = useRuntimeConfig()
const { isSmall } = useScreenBreakPoints()

const MTE_BASE_URL = runtimeConfig.public.MTE_BASE_URL

const links = ref([])
const version = ref(null)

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

const getURL = () => {
  if (props.entityType) {
    return `/entities/${props.portfolioId}`
  }

  if (props.partnerType == null) {
    throw new Error('Partner type required')
  }

  return `${MTE_BASE_URL}/partner-portfolios/${props.portfolioId}`
}

const {
  data: portfolio,
  meta,
  pending,
  refresh,
} = useResource(getURL(), {
  params: { partner: props.partnerType, entity_type: props.entityType },
})

const getMonthlyReturns = () => {
  let _accountPath = `${props.accountType}s`
  if (props.accountType === 'signal-account') {
    _accountPath = 'strategies'
  }

  return `${MTE_BASE_URL}/${_accountPath}/${props.portfolioId}/monthly-returns`
}

const { data: originalMonthlyReturns } = useResource(getMonthlyReturns())

const isShowPositions = computed(() => {
  if (props.entityType == null) {
    return true
  }
  return meta.value?.is_position_accessible
})

const { data: monthlyPerformances } = useResource(
  `${MTE_BASE_URL}/performances`,
  {
    params: {
      id: props.portfolioId,
      type: props.accountType,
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

const chartConfiguration = computed(() => ({
  staticPlot: isSmall.value,
}))

watch(portfolio, (_portfolio) => {
  links.value = [props.indexPageLink, { name: _portfolio.name }]

  version.value = _portfolio?.current_monthly_performance_version
})
</script>
