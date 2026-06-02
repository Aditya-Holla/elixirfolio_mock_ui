<template>
  <div class="container">
    <PartnerPortfolio
      :portfolio-id="String(route.params.portfolioId)"
      :index-page-link="{ name: 'MTE Portfolios', to: '/mte-portfolios' }"
      partner-type="my-stock-dna"
      img-src="/partners/my-time-equity.png"
      disable-positions
    />
  </div>
</template>

<script setup lang="ts">
const route = useRoute()
</script>
