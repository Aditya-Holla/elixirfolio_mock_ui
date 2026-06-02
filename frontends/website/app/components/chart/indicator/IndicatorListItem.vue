<template>
  <td class="p-2">
    {{ indicator.cagr }}
  </td>
  <td class="p-2">
    {{ indicator.standardDeviation }}
  </td>
  <td class="p-2">
    {{ indicator.peakDrawDown }}
  </td>
  <td class="p-2">
    {{ indicator.sharpeRatio }}
  </td>
  <td class="p-2">
    {{ indicator.marRatio }}
  </td>
</template>

<script setup lang="ts">
defineProps<{
  indicator: Indicator
}>()
</script>
