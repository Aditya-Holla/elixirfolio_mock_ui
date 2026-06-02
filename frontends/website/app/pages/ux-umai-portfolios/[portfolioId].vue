<template>
  <div class="container">
    <PartnerPortfolio
      :portfolio-id="String(route.params.portfolioId)"
      :index-page-link="{
        name: 'UX UMAi Portfolios',
        to: '/ux-umai-portfolios',
      }"
      partner-type="ux-wealth"
      img-src="/partners/UxWealth-logo-blue.png"
    />
  </div>
</template>

<script setup lang="ts">
const route = useRoute()
</script>
