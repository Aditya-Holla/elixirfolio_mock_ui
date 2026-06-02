<template>
  <div class="container">
    <PartnerPortfolio
      :portfolio-id="String(route.params.portfolioId)"
      :index-page-link="{
        name: 'WealthPaver Portfolios',
        to: '/wealth-paver-portfolios',
      }"
      partner-type="wealth-paver"
      :img-src="WealthPaver"
    />
  </div>
</template>

<script setup lang="ts">
import WealthPaver from '~/assets/images/advisor-partners/wealth-paver.png'

const route = useRoute()
</script>
