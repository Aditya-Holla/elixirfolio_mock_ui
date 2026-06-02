<template>
  <div class="grid grid-cols-3 gap-8">
    <MetricBlock
      label="Shape Ratio"
      :value="metrics.sharpe?.toFixed(2)"
    />
    <MetricBlock
      label="Mar Ratio"
      :value="metrics.mar?.toFixed(2)"
    />

    <MetricBlock
      label="CAGR"
      :value="metrics.cagr?.toFixed(2)"
      prefix="%"
    />

    <MetricBlock
      label="Max DrawDown"
      :value="metrics.maxDD?.toFixed(2)"
      prefix="%"
    />

    <MetricBlock
      label="Volatility"
      :value="metrics?.volatility?.toFixed(2)"
      prefix="%"
    />
  </div>
</template>

<script setup lang="ts">
import MetricBlock from '~/components/app/ui/MetricBlock.vue'

defineProps({
  metrics: {
    type: Object,
    required: true,
  },
})
</script>
