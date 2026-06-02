<template>
  <div class="relative">
    <Darwin4WarningSection
      v-if="warnings"
      class="mb-4"
      :warnings="warnings"
    />
    <div class="flex justify-end mb-2">
      <UTooltip text="Save">
        <UButton
          v-if="isLoggedIn"
          color="primary"
          variant="ghost"
          icon="i-lucide-bookmark"
          @click="isSaveModalOpen = true"
        />
      </UTooltip>
    </div>

    <SaveConfigurationModal
      v-model="isSaveModalOpen"
      :optimization-id="optimizationId"
      :config-id="savedConfigurationId"
    />

    <Tabs :class="{ 'h-full blur-xs': isLoading }">
      <TabItem title="Performance">
        <DarwinMetricsTable :metrics="result.metrics" />
        <PerformanceChart
          :key="`performance-${performanceKey}`"
          :highlight-entity="result.performances[0]"
          allow-add-indicator
          @update:indicators="$emit('update:indicators', $event)"
        >
          <template #additional>
            <Darwin4ReportDownloader
              :result="result"
              :returns-url="optimizationResult?.returns_url"
              :optimization-id="optimizationId"
            />
          </template>
        </PerformanceChart>
      </TabItem>

      <TabItem
        :key="`allocation-${allocationKey}`"
        title="Allocations"
      >
        <Darwin4AllocationChart
          :allocations="result.allocations"
          :is-allocation-accessible="isAllocationAccessible"
          @refresh="getOptimizerResult"
        >
          <template #additional>
            <Darwin4ReportDownloader
              :result="result"
              :returns-url="optimizationResult?.returns_url"
              :optimization-id="optimizationId"
            />
          </template>
        </Darwin4AllocationChart>
      </TabItem>

      <TabItem title="Monthly Returns">
        <PerformanceTable :performances="result.monthlyReturns" />
        <PortfolioStressTest
          class="mt-8"
          :optimization-id="optimizationId"
        />
      </TabItem>

      <TabItem
        title="Fear & Greed Analysis"
        :is-load-immediate="false"
      >
        <FearGreedAnalysis :optimization-id="optimizationId" />
      </TabItem>
      <TabItem
        title="Player Analysis"
        :is-load-immediate="false"
      >
        <PlayerContribution :optimization-id="optimizationId" />
      </TabItem>
    </Tabs>
    <UIcon
      v-if="isLoading"
      name="i-lucide-loader-circle"
      class="animate-spin absolute left-1/2 top-1/2 text-5xl text-blue-500"
    />
  </div>
</template>

<script setup lang="ts">
import Tabs from '~/components/app/ui/tabs/Tabs.vue'
import TabItem from '~/components/app/ui/tabs/TabItem.vue'
import PerformanceChart from '~/components/chart/PerformanceChart.vue'
import PerformanceTable from '~/components/performance-table/PerformanceTable.vue'
import FearGreedAnalysis from '~/components/player-analysis/FearGreedAnalysis.vue'
import PlayerContribution from '~/components/player-analysis/PlayerContribution.vue'
import PortfolioStressTest from '~/components/player-analysis/PortfolioStressTest.vue'

const props = defineProps({
  optimizationResult: {
    type: Object,
    required: true,
  },
  warnings: {
    type: [Object, null],
    required: true,
  },
  isAllocationAccessible: {
    type: Boolean,
    default: true,
  },
  savedConfigurationId: {
    type: Number,
    default: undefined,
  },
})

defineEmits(['update:indicators'])

const toast = useToast()
const { isLoggedIn } = useAuth()
const { getAllocations } = useDummyAllocation(
  10,
  new Date('2024-01-01'),
  new Date('2024-06-01'),
)

const allocationKey = ref('')
const performanceKey = ref('')
const isLoading = ref(true)
const isSaveModalOpen = ref(false)
const result = ref({
  performances: [],
  allocations: [],
  monthlyReturns: props.optimizationResult?.monthly_returns || {},
  returns: [],
  metrics: props.optimizationResult?.portfolio_metrics || {},
})
const optimizationId = ref(props.optimizationResult.optimization_id)

const getOptimizerResult = async () => {
  isLoading.value = true

  const { data: _result, error } = await useGet('optimize', {
    options: {
      key: 'optimizer-result',
    },
    params: {
      optimization_id: optimizationId.value,
    },
  })

  if (error) {
    toast.add({ title: 'Something went wrong', color: 'error' })
    isLoading.value = false
    return
  }

  if (isLoggedIn.value) {
    await setAllocations(_result?.weights_url)
  }

  isLoading.value = false
}

const setAllocations = async (allocations_url: string) => {
  isLoading.value = true
  let allocations = null

  if (allocations_url && isLoggedIn.value) {
    const { data } = await useGet(allocations_url)
    allocations = data
  }
  else {
    allocations = getAllocations()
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

onMounted(async () => {
  await setPerformances(props.optimizationResult?.performances_url)
  await setAllocations(props.optimizationResult?.weights_url)
})
</script>
