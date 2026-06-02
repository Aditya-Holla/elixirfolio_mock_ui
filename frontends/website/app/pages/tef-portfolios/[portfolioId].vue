<template>
  <div class="container">
    <PartnerPortfolio
      :portfolio-id="String(route.params.portfolioId)"
      :index-page-link="{ name: 'TEF Portfolios', to: '/tef-portfolios' }"
      :img-src="TrendEquitiesFunds"
      entity-type="portfolio"
    />
  </div>
</template>

<script setup lang="ts">
import TrendEquitiesFunds from '~/assets/images/advisor-partners/trend-equities-funds.png'

const route = useRoute()
</script>
