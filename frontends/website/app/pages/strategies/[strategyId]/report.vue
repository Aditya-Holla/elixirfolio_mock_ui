<script setup lang="ts">
provide('configuration', ref({ exchange: 'usa' }))
const route = useRoute()
</script>

<template>
  <EntityReportPreview
    :entity-id="Number(route.params.strategyId)"
    entity-type="signal-account"
    class="container flex justify-center print:max-w-full"
  />
</template>
