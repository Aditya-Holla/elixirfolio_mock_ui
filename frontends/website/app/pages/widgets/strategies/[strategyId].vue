<template>
  <div :class="{ container: isContainerEnabled }">
    <PartnerPortfolio
      :portfolio-id="String(route.params.strategyId)"
      :index-page-link="{
        name: 'Strategies',
        to: '/widgets/strategies',
      }"
      entity-type="signal-account"
      account-type="signal-account"
      allow-performance-chart-indicators
    />
  </div>
</template>

<script setup lang="ts">
const route = useRoute()

provide('configuration', ref({ exchange: 'usa' }))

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
