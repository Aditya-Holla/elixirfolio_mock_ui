<script setup lang="ts">
const props = withDefaults(defineProps<{
  optimizationResult: Darwin5OptimizationResult
  warnings: Record<string, unknown> | null
  isAllocationAccessible?: boolean
  disableShareLink?: boolean
  disableReportManager?: boolean
  savedConfigurationId?: number
}>(), {
  isAllocationAccessible: true,
  disableShareLink: false,
  disableReportManager: false,
})

const darwinState = inject<Ref<Darwin5State>>('configuration')
const { isSmall } = useScreenBreakPoints()
const { isLoggedIn } = useAuth()

const isLoading = ref(false)
const indicators = ref([])

const optimizationId = ref(props.optimizationResult.optimization_id)
const chartConfiguration = computed(() => ({
  staticPlot: isSmall.value,
}))

const selectedRiskLevel = ref()
const selectedPeriod = ref()
const stressTestRef = useTemplateRef('stressTestRef')

const shareCanonicalUrl = computed(() =>
  useDarwin5ShareLink(darwinState?.value, indicators.value, optimizationId.value),
)

const shareSummaryText = computed(() =>
  buildShareText('Checkout this strategy that I created using the Darwin Optimizer.'),
)

const getShareImageFile = async (): Promise<File | null> => {
  if (!import.meta.client) return null
  try {
    const domain = window.location.host
    const scheme = domain.endsWith('.test') ? 'http' : 'https'
    const res = await fetch(`${scheme}://${domain}/darwin-og-image/${encodeURIComponent(optimizationId.value)}?engine=5`)
    if (!res.ok) return null
    const blob = await res.blob()
    return new File([blob], 'darwin5-sparkline.png', { type: 'image/png' })
  }
  catch {
    return null
  }
}

const isSaveModalOpen = ref(false)

const onMonthlyReturnsAnalyze = () => {
  stressTestRef.value?.analyze()
}
</script>

<template>
  <div class="relative">
    <div class="flex justify-end space-x-2">
      <Darwin5ShareLink
        v-if="!disableShareLink"
        :canonical-url="shareCanonicalUrl"
        title="myStockDNA Darwin Portfolio"
        :summary-text="shareSummaryText"
        :get-image-file="getShareImageFile"
      />
      <UTooltip text="Save">
        <UButton
          v-if="isLoggedIn"
          color="primary"
          variant="ghost"
          icon="i-lucide-bookmark"
          @click="isSaveModalOpen = true"
        />
      </UTooltip>
      <Darwin5ReportManager
        v-if="!disableReportManager"
        :optimization-id="optimizationId"
      />
    </div>

    <SaveConfigurationModal
      v-model="isSaveModalOpen"
      :optimization-id="optimizationId"
      :config-id="savedConfigurationId"
    />
    <Darwin4WarningSection
      v-if="warnings"
      class="mb-4"
      :warnings="warnings"
    />
    <Tabs :class="{ 'h-full blur-xs': isLoading }">
      <TabItem title="Performance">
        <Darwin5PerformanceAnalysis
          v-model:indicators="indicators"
          class="mt-4"
          :optimization-id="optimizationId"
          :chart-configuration="chartConfiguration"
        />
      </TabItem>

      <TabItem
        title="Monthly Returns"
        :is-load-immediate="false"
      >
        <Darwin5MonthlyReturns
          v-model:risk-level="selectedRiskLevel"
          v-model:period="selectedPeriod"
          :optimization-id="optimizationId"
          auto-analyze
          :chart-configuration="chartConfiguration"
          @analyze="onMonthlyReturnsAnalyze"
        />
        <Darwin5StressTestAnalysis
          ref="stressTestRef"
          v-model:risk-level="selectedRiskLevel"
          v-model:period="selectedPeriod"
          class="mt-8"
          :optimization-id="optimizationId"
          auto-analyze
          disable-console
        />
      </TabItem>

      <TabItem
        title="Fear & Greed"
        :is-load-immediate="false"
      >
        <Darwin5FearGreedAnalysis
          :optimization-id="optimizationId"
          auto-analyze
          :chart-configuration="chartConfiguration"
        />
      </TabItem>

      <TabItem
        title="Allocations"
        :is-load-immediate="false"
      >
        <Darwin5AllocationAnalysis
          :optimization-id="optimizationId"
          auto-analyze
          :chart-configuration="chartConfiguration"
          :is-allocation-accessible="isAllocationAccessible"
        />
      </TabItem>

      <TabItem
        title="Players"
        :is-load-immediate="false"
      >
        <Darwin5PlayerPerformanceAnalysis
          v-model:indicators="indicators"
          class="mt-4"
          :optimization-id="optimizationId"
          :chart-configuration="chartConfiguration"
        />
      </TabItem>
      <TabItem
        title="Player Analysis"
        :is-load-immediate="false"
      >
        <Darwin5PlayerContribution
          :optimization-id="optimizationId"
          auto-analyze
          :chart-configuration="chartConfiguration"
        />
      </TabItem>
      <TabItem
        title="Chaos Monkey"
        :is-load-immediate="false"
      >
        <Darwin5ChaosMonkeyAnalysis
          class="mt-4"
          :optimization-id="optimizationId"
          :chart-configuration="chartConfiguration"
        />
      </TabItem>
      <TabItem
        title="Retirement"
        :is-load-immediate="false"
      >
        <Darwin5RetirementAnalysis
          class="mt-4"
          :optimization-id="optimizationId"
          :chart-configuration="chartConfiguration"
          :management-fee="((darwinState?.configuration?.slippage as number) ?? 0) * 100"
        />
      </TabItem>
    </Tabs>
    <UIcon
      v-if="isLoading"
      name="i-lucide-loader-circle"
      class="animate-spin absolute left-1/2 top-1/2 text-5xl text-blue-500"
    />
  </div>
</template>
