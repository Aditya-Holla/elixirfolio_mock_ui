<template>
  <div :class="{ container: isContainerEnabled }">
    <PartnerPortfolio
      :portfolio-id="String(route.params.portfolioId)"
      :index-page-link="{
        name: 'Portfolios',
        to: '/widgets/portfolios',
      }"
      partner-type="public-portfolio"
      entity-type="portfolio"
    />
  </div>
</template>

<script setup lang="ts">
const route = useRoute()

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
