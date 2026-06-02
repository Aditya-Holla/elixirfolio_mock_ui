<script setup lang="ts">
const open = defineModel('open', { type: Boolean, required: true })
const entities = defineModel('entities', { type: Array, required: true })
const emit = defineEmits(['done', 'close'])

const runtimeConfig = useRuntimeConfig()
const { currentTab, tabs } = useTabs([
  {
    id: 'performance',
    label: 'Performance',
    icon: 'i-lucide-chart-line',
    slot: 'performance',
    isPermanent: true,
  },
])

const benchmarkPerformance = ref({})
const isLoading = ref(true)
const MTE_BASE_URL = runtimeConfig.public.MTE_BASE_URL

const onClose = (isSuccess: boolean = false) => {
  open.value = false
  emit('close', isSuccess)
}

const getTickerPerformance = async (id: string, period: string = 'monthly'): Promise<object[]> => {
  const { data, error } = await useGet(
    `${MTE_BASE_URL}/tickers/${id}/performances`,
    {
      params: { period },
    },
  )

  if (error) {
    return []
  }
  return data?.data
}

const indicators = computed(() => {
  const _indicators = entities.value.map((entity: object) => {
    return {
      id: entity?.entity_id,
      type: entity?.entity_type,
      name: entity?.name,
      performances: entity?.performances,
    }
  })

  return _indicators
})

const getDarwinPortfolioPerformance = async (optimizationID: string): Promise<object | undefined> => {
  const { data, error } = await usePost(
    `/optimize-v2/reports`,
    {
      optimization_id: optimizationID,
      type: 'performance',
    },
  )

  if (error) {
    return
  }
  return JSON.parse(data as string)
}

onMounted(async () => {
  benchmarkPerformance.value['monthly'] = await getTickerPerformance('SPY')

  const allPromises = entities.value.map((entity: object) =>
    getDarwinPortfolioPerformance(entity?.optimization_id))

  const responses = await Promise.all(allPromises)

  responses.forEach((response, index) => {
    const entity: object = entities.value[index]
    const performances = {}
    let performance: object[] = []

    if (response == null) {
      performances['monthly'] = performance
      entity['performances'] = performances
      return
    }

    const darwinResult = entity?.darwin_result
    const engine = Number(darwinResult?.engine)

    if (engine === 5) {
      const riskLevel = darwinResult?.darwin_state?.configuration?.risk_level_for_optimization
      performance = response[riskLevel]
    }
    if (engine === 4) {
      performance = response
    }
    performance = Object.entries(performance).map(([date, value]) => {
      const parts = date.split('-')
      parts[2] = '01'

      return {
        date: parts.join('-'),
        performance: parseFloat(value) * 100,
      }
    })

    performances['monthly'] = performance
    entity['performances'] = performances
  })
  isLoading.value = false
})
</script>

<template>
  <UModal
    v-model:open="open"
    title="Compare"
    description="Compare selected dynamic portfolios and strategies"
    :ui="{ footer: 'justify-end', content: 'lg:min-w-9/12 h-11/12', overlay: 'bg-black/75' }"
    :close="{ onClick: () => onClose(false) }"
  >
    <template #body>
      <UTabs
        v-model="currentTab"
        :items="tabs"
        variant="link"
        :unmount-on-hide="false"
      >
        <template #performance>
          <div>
            <PerformanceChart
              v-if="!isLoading"
              :default-period="5 * 12"
              hide-period-type-selector
              :entities="indicators"
            />
            <div
              v-else
              class="flex h-100 justify-center items-center"
            >
              <UIcon
                name="i-lucide-loader-circle"
                class="size-12 text-info-500 animate-spin"
              />
            </div>
          </div>
        </template>
      </UTabs>
    </template>
  </UModal>
</template>
