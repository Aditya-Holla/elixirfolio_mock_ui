<template>
  <div class="grid grid-cols-3 gap-8">
    <MetricBlock
      label="Shape Ratio"
      :value="strategy.metrics?.sharpe_ratio?.toFixed(2)"
    />
    <MetricBlock
      label="Mar Ratio"
      :value="strategy.metrics?.mar_ratio?.toFixed(2)"
    />

    <MetricBlock
      label="CAGR"
      :value="strategy.metrics?.cagr?.toFixed(2)"
      prefix="%"
    />
    <MetricBlock
      label="Standard Deviation"
      :value="strategy.metrics?.standard_deviation?.toFixed(2)"
      prefix="%"
    />

    <MetricBlock
      label="Max DrawDown"
      :value="strategy.metrics?.max_draw_down?.toFixed(2)"
      prefix="%"
    />
  </div>
</template>

<script setup lang="ts">
import MetricBlock from '~/components/app/ui/MetricBlock.vue'

defineProps({
  strategy: {
    type: Object,
    required: true,
  },
})
</script>
