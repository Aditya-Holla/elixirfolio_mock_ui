<script setup lang="ts">
const props = withDefaults(defineProps<{
  indicators: {
    id: number
    name: string
    type: string
  }[]
}>(), {})

const open = defineModel('open', { type: Boolean, required: true })
const emit = defineEmits(['done', 'close'])

const runtimeConfig = useRuntimeConfig()
const { currentTab, tabs } = useTabs([
  {
    id: 'performance',
    label: 'Performance',
    icon: 'i-lucide-chart-line',
    slot: 'performance',
    isPermanent: true,
    unmountOnHide: false,
  },
  {
    id: 'allocations',
    label: 'Allocations',
    icon: 'i-lucide-grid-2x2',
    slot: 'allocations',
    isPermanent: true,
    unmountOnHide: false,
  },
])

const players = computed(() =>
  props.indicators.map(indicator => ({
    player_id: indicator.id,
    player_type: indicator.type,
  })),
)

const entities = ref([])
const isLoading = ref(true)
const MTE_BASE_URL = runtimeConfig.public.MTE_BASE_URL

const onClose = (isSuccess: boolean = false) => {
  open.value = false
  emit('close', isSuccess)
}

const getPerformance = async (id: number | string, type: string, period: string = 'monthly'): Promise<object[]> => {
  const { data, error } = await useGet(
    `${MTE_BASE_URL}/performances`,
    {
      params: {
        id, type, period,
      },
    },
  )

  if (error) {
    return []
  }
  return data?.data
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

onMounted(async () => {
  const allPromises = props.indicators.map(async (indicator: object) => {
    const performances = {}

    if (indicator.type === 'ticker') {
      performances['monthly'] = await getTickerPerformance(indicator.id)
    }
    else {
      performances['monthly'] = await getPerformance(indicator.id, indicator.type)
    }
    return {
      ...indicator,
      performances,
    }
  })

  entities.value = await Promise.all(allPromises)
  isLoading.value = false
})
</script>

<template>
  <UModal
    v-model:open="open"
    title="Compare"
    description="Compare selected curated portfolios and strategies"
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
              :entities="entities"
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

        <template #allocations>
          <EntityAllocationCompare
            :players="players"
            title="Allocations"
          />
        </template>
      </UTabs>
    </template>
  </UModal>
</template>
