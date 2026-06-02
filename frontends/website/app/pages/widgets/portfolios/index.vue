<template>
  <div
    class="flex-1 py-4 text-sm"
    :class="{ container: isContainerEnabled }"
  >
    <PortfolioHeader title="Level 1 UMAi Portfolios">
      <template #headerAdditional>
        <span class="text-xs italic text-gray-500">
          Performance numbers updated daily in the monthly table and every 15
          minutes in the list view.
        </span>
      </template>
      <template #description>
        <p>
          Imagine a scenario where managers or strategies vie for the privilege
          to be part of a portfolio, rather than an investor selecting them.
          Darwin orchestrates this competition by managing allocations across
          multiple strategies.
        </p>

        <p>
          Think of strategies as teams or virtual ETFs created to be aggressive,
          defensive, or market-neutral. These virtual ETFs compete to make it
          into the portfolio, but once selected, they work together to win. Our
          RIA and Hedge Fund partners leverage Darwin to manage allocations
          according to their clients' risk preferences. By boosting allocations
          to high-performing strategies and trimming those that underperform,
          Darwin is designed to continually "evolve."
        </p>

        <p>
          UMAi stands for Unified Managed AI portfolios. Below, you'll find
          selected portfolios available to our advisor network through our
          distribution partners. Each portfolio features curated strategies
          competing for a place. You can explore the curated strategies
          <a
            href="/widgets/strategies"
            class="text-blue-500"
          > here </a>.
        </p>
      </template>
    </PortfolioHeader>

    <PortfolioBody
      class="mt-8"
      disable-indices
      :listing-code="LISTING_CODE"
      @select="navigateTo(`${route.path}/${$event?.id}`)"
    />
  </div>
</template>

<script setup lang="ts">
const route = useRoute()

const runtimeConfig = useRuntimeConfig()
const LISTING_CODE = runtimeConfig.public.L1_LISTING_CODE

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
