<script setup lang="ts">
const route = useRoute()

provide('configuration', ref({ exchange: 'usa' }))
</script>

<template>
  <EntityReportPreview
    :entity-id="Number(route.params.portfolioId)"
    entity-type="portfolio"
    class="container flex justify-center print:max-w-full"
  />
</template>
