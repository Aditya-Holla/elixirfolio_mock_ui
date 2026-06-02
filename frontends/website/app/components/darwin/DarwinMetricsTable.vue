<template>
  <div
    v-if="experiments?.includes('metrics')"
    class="overflow-y-auto"
  >
    <table class="w-full border text-xs">
      <thead>
        <tr>
          <td
            v-for="(portfolioMetric, index) in portfolioMetrics"
            :key="index"
            class="whitespace-nowrap bg-gray-100 p-2"
            :class="
              portfolioMetric.header === 'Name' ? 'text-left' : 'text-right'
            "
          >
            {{ portfolioMetric.header }}
          </td>
        </tr>
      </thead>
      <tbody>
        <tr class="text-right text-xs">
          <td
            v-for="(portfolioMetric, index) in portfolioMetrics"
            :key="index"
            class="p-2 text-right"
          >
            {{ portfolioMetric.metric
            }}<span v-if="portfolioMetric?.isPercentage">%</span>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup lang="ts">
const props = defineProps({
  metrics: {
    type: Object,
    required: true,
  },
})

const route = useRoute()

const query = route.query
const experiments = query?.enabled_experiments?.split(',') ?? []

const portfolioMetrics = computed(() => {
  const metrics = props.metrics

  return [
    { metric: 'Portfolio', header: 'Name' },
    {
      metric: (metrics.cagr * 100).toFixed(2),
      header: 'CAGR',
      isPercentage: true,
    },
    {
      metric: (metrics.standard_deviation * 100).toFixed(2),
      header: 'Std. Deviation',
      isPercentage: true,
    },
    {
      metric: (metrics.max_drawdown * 100).toFixed(2),
      header: 'Peak Draw-Down',
      isPercentage: true,
    },
    { metric: metrics.sharpe_ratio?.toFixed(2), header: 'Sharpe Ratio' },
    { metric: metrics.calmar_ratio?.toFixed(2), header: 'MAR Ratio' },
    { metric: metrics.alpha?.toFixed(2), header: 'Alpha' },
    { metric: metrics.beta?.toFixed(2), header: 'Beta' },
    {
      metric: metrics.annualized_volatility?.toFixed(2),
      header: 'Annualized Volatility',
    },
    {
      metric: metrics.common_sense_ratio?.toFixed(2),
      header: 'Common Sense Ratio',
    },
    { metric: metrics.omega_ratio?.toFixed(2), header: 'Omega Ratio' },
    { metric: metrics.sortino_ratio?.toFixed(2), header: 'Sortino Ratio' },
    { metric: metrics.tail_ratio?.toFixed(2), header: 'Tail Ratio' },
    {
      metric: (metrics.total_profit * 100)?.toFixed(2),
      header: 'Total Profit',
      isPercentage: true,
    },
    { metric: metrics.value_at_risk?.toFixed(2), header: 'Value At Risk' },
  ]
})
</script>
