<template>
  <div class="container flex-1 py-4 text-sm">
    <PortfolioHeader
      title="TEF Portfolios"
      :img-src="TrendEquitiesFunds"
    >
      <template #description>
        <p>
          These are the portfolios that TEF would allocate to. Each portfolio
          consists of the same strategies (<a
            href="https://www.mystockdna.com/strategies"
            target="_blank"
            class="text-blue-500"
          >
            www.mystockdna.com/strategies </a>); but optimized for a different risk level or standard deviation.
          The TEF3 Portfolio - Current would be the current portfolio allocated.
          The risk level would change monthly depending on the performance of
          the overall fund.
        </p>
      </template>
    </PortfolioHeader>

    <PortfolioBody
      class="mt-8"
      disable-indices
      view-type="1"
      listing-code="tef-portfolios"
      @select="navigateTo(`${route.path}/${$event?.id}`)"
    />
  </div>
</template>

<script setup lang="ts">
import TrendEquitiesFunds from '~/assets/images/advisor-partners/trend-equities-funds.png'

const route = useRoute()
</script>
