<template>
  <div class="container flex-1 py-4 text-sm">
    <PortfolioHeader title="Level 1 UMAi Portfolios">
      <template #headerAdditional>
        <span class="text-xs italic text-gray-500">
          Performance numbers updated daily in the monthly table and every 15
          minutes in the list view.
        </span>
      </template>
      <template #description>
        <p>
          The Moneyball philosophy extends beyond individual players to how teams are constructed. Rather than relying on discretionary selection, the Darwin research framework evaluates multiple rules-based strategies within a structured analytical system.
        </p>

        <strong>What Are UMAi Portfolios?</strong>

        <p>
          UMAi (Unified Managed AI) portfolios are Level 1 analytical models operating at an aggregate level above Level 0 strategies. These models do not allocate directly to individual securities. Instead, they generate simulated relative weights across multiple Level 0 models, each representing a distinct analytical risk posture or style of exposure.
        </p>

        <p>
          Each underlying Level 0 model continues to operate independently under its own predefined rules. The Level 1 framework evaluates comparative historical behavior across these models and computes simulated relative weights based on observed stability, consistency, and risk-adjusted characteristics. This process occurs without modifying the internal logic of the underlying models.
        </p>

        <p>
          Rather than emphasizing prediction, this structure illustrates how combinations of distinct analytical risk profiles have historically interacted across different market environments.
        </p>

        <strong>
          How to Interpret These Portfolios

        </strong>

        <p>
          The portfolios presented below reflect research-based, model-derived historical simulations and are provided for informational and educational purposes only. They do not represent actual trading, discretionary portfolio management, or personalized investment advice.
        </p>

        <p>
          Any implementation of model-derived outputs requires the involvement and fiduciary oversight of a registered investment adviser.
          You can explore the curated strategies
          <a
            href="/strategies"
            target="_blank"
            class="text-blue-500"
          > here </a>.
        </p>
      </template>
    </PortfolioHeader>

    <PortfolioBody
      class="mt-8"
      :listing-code="LISTING_CODE"
      indices-position="BOTTOM"
      @select="navigateTo(`${route.path}/${$event?.id}`)"
    />
  </div>
</template>

<script setup lang="ts">
const runtimeConfig = useRuntimeConfig()
const LISTING_CODE = runtimeConfig.public.L1_LISTING_CODE

definePageMeta({
  middleware(to) {
    to.meta.layout = to.query?.minimal_layout === '1' ? false : 'default'
  },
})

const route = useRoute()
</script>
