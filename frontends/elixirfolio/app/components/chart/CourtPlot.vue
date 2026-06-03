<script setup lang="ts">
// A thin Plotly wrapper for the consumer court. Own copy (the brief asks us not
// to import across apps), modelled on the website's PlotlyChart. Emits the
// clicked ticker, which the court uses to select a player.
import Plotly from 'plotly.js-dist-min'

const props = defineProps<{
  data: unknown[]
  layout: Record<string, unknown>
  config?: Record<string, unknown>
}>()

const emit = defineEmits<{ pointClick: [ticker: string] }>()

const plotElement = ref<HTMLElement | null>(null)

const render = () => {
  if (!plotElement.value) return
  Plotly.react(plotElement.value, props.data as never, props.layout as never, {
    responsive: true,
    displayModeBar: false,
    ...props.config,
  })
}

watch(() => props.data, render, { deep: true })

onMounted(() => {
  render()
  // The court puts the raw ticker as the last customdata element.
  ;(plotElement.value as unknown as { on: (e: string, cb: (ev: { points?: Array<{ customdata?: unknown[], text?: string }> }) => void) => void })
    ?.on('plotly_click', (event) => {
      const point = event.points?.[0]
      const ticker = (point?.customdata?.at(-1) as string | undefined) ?? point?.text
      if (ticker) emit('pointClick', String(ticker))
    })
})

onBeforeUnmount(() => {
  if (plotElement.value) Plotly.purge(plotElement.value)
})
</script>

<template>
  <div
    ref="plotElement"
    class="ef-court-plot"
  />
</template>

<style scoped>
.ef-court-plot {
  width: 100%;
}
</style>
