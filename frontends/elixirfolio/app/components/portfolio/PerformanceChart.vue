<script setup lang="ts">
// A calm area chart of portfolio value over time. Lightweight SVG so it stays on
// theme without pulling Plotly onto this screen. Uses the optimization result's
// performance series where the engine returns one; otherwise the derived series
// from usePortfolioModel.
const props = defineProps<{
  series: Array<{ t: string, value: number }>
}>()

const W = 720
const H = 240
const PAD = 8

const geometry = computed(() => {
  const pts = props.series
  if (pts.length < 2) return null
  const values = pts.map(p => p.value)
  const min = Math.min(...values)
  const max = Math.max(...values)
  const span = max - min || 1
  const x = (i: number) => PAD + (i / (pts.length - 1)) * (W - PAD * 2)
  const y = (v: number) => PAD + (1 - (v - min) / span) * (H - PAD * 2)

  const line = pts.map((p, i) => `${i === 0 ? 'M' : 'L'} ${x(i).toFixed(1)} ${y(p.value).toFixed(1)}`).join(' ')
  const area = `${line} L ${x(pts.length - 1).toFixed(1)} ${H - PAD} L ${x(0).toFixed(1)} ${H - PAD} Z`
  return { line, area }
})
</script>

<template>
  <div>
    <svg
      v-if="geometry"
      :viewBox="`0 0 ${W} ${H}`"
      class="h-56 w-full"
      preserveAspectRatio="none"
    >
      <defs>
        <linearGradient
          id="ef-perf-fill"
          x1="0"
          y1="0"
          x2="0"
          y2="1"
        >
          <stop
            offset="0%"
            stop-color="#7c9b75"
            stop-opacity="0.28"
          />
          <stop
            offset="100%"
            stop-color="#7c9b75"
            stop-opacity="0"
          />
        </linearGradient>
      </defs>
      <path
        :d="geometry.area"
        fill="url(#ef-perf-fill)"
      />
      <path
        :d="geometry.line"
        fill="none"
        stroke="#4f7d4a"
        stroke-width="2"
        stroke-linejoin="round"
        stroke-linecap="round"
      />
    </svg>
    <div class="mt-2 flex justify-between text-xs text-faint">
      <span>{{ series[0]?.t }}</span>
      <span>{{ series[series.length - 1]?.t }}</span>
    </div>
  </div>
</template>
