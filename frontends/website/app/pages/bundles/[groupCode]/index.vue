<script setup lang="ts">
const DarwinPortfolioGroup = 'darwin-portfolio-group'
const route = useRoute()

const {
  data: group,
  pending,
  refresh,
  error,
} = useResource(`/portfolio-bundle/${route.params?.groupCode}`, {
  params: {},
  immediate: false,
})
const { isLoggedIn } = useAuth()

const groupEntities = computed(() => group.value?.group_entities
  ?.filter((entity: object) => entity?.entity_type != DarwinPortfolioGroup)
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

const darwinGroupEntities = computed(() => group.value?.group_entities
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
          <USkeleton
            v-if="pending"
            class="h-6 self-center w-full lg:w-1/12"
          />
          <h2
            v-else
            class="text-xl font-bold self-center"
          >
            {{ group?.name }}
          </h2>
        </div>
        <div
          v-if="pending"
          class="grid gap-2 mt-4"
        >
          <USkeleton class="h-4 w-3/4" />
          <USkeleton class="h-4 w-2/4" />
          <USkeleton class="h-4 w-4/5" />
        </div>
        <ExpandableTextView
          v-else-if="group?.description"
          is-collapse-only-mobile-view
          class="mt-4 space-y-4 md:mt-8"
        >
          <RichTextRenderer
            v-if="group?.description"
            :content="group?.description"
          />
        </ExpandableTextView>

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
              :download-file-url="`/groups/${group?.id}/player-subscriptions-allocations`"
            />
          </template>

          <template #darwin-portfolios>
            <DarwinPortfoliosBundleList
              :entities="darwinGroupEntities"
              :loading="pending"
              :download-file-url="`/groups/${group?.id}/player-subscriptions-allocations`"
            />
          </template>
        </UTabs>
      </RestrictedContentOverlay>
    </AuthenticationOverlay>
  </div>
</template>
