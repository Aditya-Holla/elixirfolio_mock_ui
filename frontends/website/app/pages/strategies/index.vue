<template>
  <div class="container flex-1 py-4 text-sm">
    <PortfolioHeader title="Level 0 SMAi Strategies">
      <template #headerAdditional>
        <span class="text-xs italic text-gray-500">
          Performance numbers updated daily in the monthly table and every 15
          minutes in the list view.
        </span>
      </template>
      <template #description>
        <p>
          Think of stocks as players and strategies as teams. Inspired by a “Moneyball” philosophy, the Darwin analytical framework evaluates players using predefined, quantitative criteria rather than forecasts, narratives, or discretionary judgment.
        </p>

        <strong>Within this framework:</strong>
        <ul class="ml-4 lg:ml-12 list-disc">
          <li>
            “Players” refer to individual stocks, ETFs, or strategy representations evaluated using systematic rules.
          </li>

          <li>
            Player statistics are derived from historical financial and market data.
          </li>

          <li>
            “Winning” refers to exhibiting more consistent historical risk-adjusted behavior in simulated evaluations, rather than maximizing short-term returns.
          </li>

          <li>
            Roster construction reflects the structured organization of components within a rules-based analytical model.
          </li>
        </ul>

        <strong>What Are SMAi Strategies?</strong>

        <p>
          SMAi (Separately Managed AI) strategies are Level 0 rules-based analytical models characterized by predefined risk postures such as aggressive, defensive, or market-neutral. In traditional portfolio terminology, they may be referred to as “sleeves,” reflecting their role as distinct analytical components within a broader multi-model framework.
        </p>

        <p>
          Each Level 0 model evaluates a predefined universe of representative stocks and exchange-traded funds (ETFs) spanning equities, fixed income, gold, and the U.S. dollar. Using systematic criteria, the framework generates simulated allocation outputs based on observed historical risk and performance characteristics over time.
        </p>

        <strong>Within a Level 0 model:</strong>
        <ul class="ml-4 lg:ml-12 list-disc">
          <li>
            Assets exhibiting more stable historical risk-adjusted behavior historically coincided with higher simulated weightings.
          </li>

          <li>
            Less consistent contributors coincided with lower simulated weightings under the model’s predefined rules.
          </li>
        </ul>

        <p>
          The analysis focuses on illustrating historical risk characteristics and drawdown behavior within a defined framework, rather than aggressive return maximization.

          The strategies listed below reflect research-based, model-derived historical simulations and are provided for informational and educational purposes only.

          You can view the portfolios offered by our advisor partners
          <a
            href="/portfolios"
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
      :name-transformer="($event: object) => $event?.name"
      @select="navigateTo(`${route.path}/${$event?.id}`)"
    />
  </div>
</template>

<script setup lang="ts">
const runtimeConfig = useRuntimeConfig()
const LISTING_CODE = runtimeConfig.public.L0_LISTING_CODE

definePageMeta({
  middleware(to) {
    to.meta.layout = to.query?.minimal_layout === '1' ? false : 'default'
  },
})

const route = useRoute()
</script>
