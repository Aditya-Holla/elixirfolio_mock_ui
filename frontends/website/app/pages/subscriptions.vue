<script setup lang="ts">
const DarwinPortfolioGroup = 'darwin-portfolio-group'

const { isLoggedIn } = useAuth()
const {
  data: subscriptionsEntities,
  pending,
  refresh,
  error,
} = useResource(`/subscriptions-entities`, {
  params: {
    per_page: 999,
  },
  immediate: false,
})

const groupEntities = computed(() => subscriptionsEntities.value
  ?.filter((entity: object) => ['portfolio', 'signal-account'].includes(entity?.entity_type))
  ?.map((entity: object) => {
    const metrics = usePerformanceMetrics(
      parseFloat(entity?.current_net_liquidation),
      entity?.metrics,
    )

    entity['metrics'] = {
      ...entity?.metrics,
      ...metrics,
    }
    return entity
  }) || [])

const darwinGroupEntities = computed(() => subscriptionsEntities.value
  ?.filter((entity: object) => entity?.entity_type === DarwinPortfolioGroup)
  ?.map((entity: object) => {
    const darwinResult = entity?.darwin_result
    const darwinConfiguration = darwinResult?.darwin_state
    const engine = Number(darwinResult?.engine)
    const metrics = darwinResult?.portfolio_metrics

    entity['status'] = entity?.optimization_id ? 'optimized' : '-'

    if (engine === 4) {
      entity['metrics'] = metrics
    }

    if (engine === 5) {
      const riskLevel = darwinConfiguration?.configuration?.risk_level_for_optimization
      entity['metrics'] = metrics?.[riskLevel]
    }
    return entity
  }) || [])

const tabItems = computed(() => {
  const items = []
  if (groupEntities.value?.length > 0) {
    items.push(
      {
        id: 'entities',
        label: 'Curated Portfolios & Strategies',
        slot: 'entities',
        isPermanent: true,
      },
    )
  }

  if (darwinGroupEntities.value?.length > 0) {
    items.push(
      {
        id: 'darwin-portfolios',
        label: 'Dynamic Portfolios & Strategies',
        slot: 'darwin-portfolios',
        isPermanent: true,
      },
    )
  }

  items.push({
    id: 'saved-portfolios',
    label: 'Saved Portfolios',
    slot: 'saved-portfolios',
    isPermanent: true,
  })

  return items
})

const { currentTab, tabs } = useTabs(tabItems)

onMounted(() => {
  if (isLoggedIn.value) {
    refresh()
  }
})
</script>

<template>
  <div class="container">
    <AuthenticationOverlay
      message="Please login to view allocations"
      @logged-in="refresh"
    >
      <RestrictedContentOverlay
        :is-restricted="error?.status === 403"
      >
        <div class="flex space-x-4">
          <UIcon
            name="i-lucide-layout-grid"
            class="text-secondary-500 size-10"
          />

          <h2 class="text-xl font-bold self-center">
            Subscriptions
          </h2>
        </div>

        <div
          v-if="pending"
          class="flex justify-center py-20"
        >
          <UIcon
            name="i-lucide-loader-circle"
            class="size-12 text-blue-500 animate-spin"
          />
        </div>
        <UTabs
          v-else
          v-model="currentTab"
          :items="tabs"
          variant="link"
          :unmount-on-hide="false"
          :ui="{ root: 'mt-8', content: 'py-4' }"
        >
          <template #entities>
            <BundleList
              :entities="groupEntities"
              :loading="pending"
              download-file-url="subscriptions/allocations"
            />
          </template>

          <template #darwin-portfolios>
            <DarwinPortfoliosBundleList
              :entities="darwinGroupEntities"
              :loading="pending"
              download-file-url="subscriptions/allocations"
            />
          </template>

          <template #saved-portfolios>
            <MyPortfoliosBundleList />
          </template>
        </UTabs>
      </RestrictedContentOverlay>
    </AuthenticationOverlay>
  </div>
</template>
