<script setup lang="ts">
import Plotly from 'plotly.js-dist-min'

const props = defineProps({
  data: {
    type: Array,
    required: true,
  },
  layout: {
    type: Object,
    default: () => {},
  },
  config: {
    type: Object,
    default: () => {},
  },
})

const plotElement = ref(null)
const emit = defineEmits<{
  pointClick: [payload: { label?: string }]
}>()

const renderChart = () => {
  Plotly.react(plotElement.value, props.data, props.layout, { responsive: true, ...props.config })
}

watch(() => props.data, renderChart)

onMounted(() => {
  renderChart()
  plotElement.value?.on('plotly_click', (event: { points?: Array<{ text?: string, customdata?: unknown[] }> }) => {
    const point = event.points?.[0]
    // Both chart composables put the raw ticker as the last customdata element
    const label = (point?.customdata?.at(-1) as string | undefined) ?? point?.text
    emit('pointClick', { label })
  })

  window.matchMedia('print').addEventListener('change', (mql) => {
    if (mql.matches) renderChart()
  })
})
</script>

<template>
  <div ref="plotElement" class="plotly-chart-container" />
</template>

<style>
@keyframes plotly-chart-in {
  from {
    opacity: 0;
    transform: scale(0.97);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}

.plotly-chart-container {
  animation: plotly-chart-in 0.6s cubic-bezier(0.16, 1, 0.3, 1) both;
  transform-origin: center top;
}
</style>
