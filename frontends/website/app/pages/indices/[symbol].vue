<template>
  <div class="container py-4">
    <IndexDetail :symbol="symbol" />
  </div>
</template>

<script setup lang="ts">
const route = useRoute()

const symbol = computed(() => String(route.params.symbol || '').toUpperCase())
</script>
