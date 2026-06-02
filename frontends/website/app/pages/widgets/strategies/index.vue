<template>
  <div
    class="flex-1 py-4 text-sm"
    :class="{ container: isContainerEnabled }"
  >
    <PortfolioHeader title="Level 0 SMAi Strategies">
      <template #headerAdditional>
        <span class="text-xs italic text-gray-500">
          Performance numbers updated daily in the monthly table and every 15
          minutes in the list view.
        </span>
      </template>
      <template #description>
        <p>
          Think of stocks as players and strategies as teams. In Darwin, these
          players compete for a spot on the team, vying for allocations based on
          the risk tolerance you set. Once on the team, they collaborate to
          achieve your financial goals.
        </p>

        <p>
          SMAi stands for Separately Managed AI strategies. Each strategy we
          offer—curated either in-house or from third parties—is designed to be
          aggressive, defensive, or market-neutral. Darwin manages these
          strategies, ensuring they compete within your portfolio for optimal
          performance.
        </p>
        <p>
          For a sneak peek, check out our curated list of strategies, each
          tailored to adapt to varying market conditions. Witness how these
          strategies have been conditioned, benched, or evolved to stay in the
          game—simply click to explore!
        </p>
        <p>
          These strategies are then combined into Level 1 Portfolios. You can
          view the portfolios offered by our advisor partners
          <a
            href="/widgets/portfolios"
            class="text-blue-500"
          > here </a>.
        </p>
      </template>
    </PortfolioHeader>

    <PortfolioBody
      class="mt-8"
      :listing-code="LISTING_CODE"
      indices-position="BOTTOM"
      :name-transformer="($event: object) => $event?.name"
      @select="navigateTo(`${route.path}/${$event?.id}`)"
    />
  </div>
</template>

<script setup lang="ts">
const route = useRoute()
const runtimeConfig = useRuntimeConfig()
const LISTING_CODE = runtimeConfig.public.L0_LISTING_CODE

const isContainerEnabled = computed(() => {
  if (route?.query?.container == 'false') {
    return false
  }
  return true
})

definePageMeta({
  layout: 'minimal',
})
</script>
