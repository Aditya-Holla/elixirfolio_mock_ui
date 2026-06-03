<script setup lang="ts">
// A multi-series line chart (growth of $100). Lightweight SVG, log-ish friendly,
// with year ticks. Each series is { name, color, values[] } sharing an index.
const props = defineProps<{
  series: Array<{ name: string, color: string, values: number[], isBenchmark?: boolean }>
  startYear: number
}>()

const W = 960
const H = 320
const PAD_L = 8
const PAD_R = 8
const PAD_T = 10
const PAD_B = 8

const geo = computed(() => {
  const all = props.series.flatMap(s => s.values)
  if (!all.length) return null
  const max = Math.max(...all)
  const min = Math.min(...all, 100)
  const span = max - min || 1
  const len = Math.max(...props.series.map(s => s.values.length))
  const x = (i: number) => PAD_L + (i / Math.max(1, len - 1)) * (W - PAD_L - PAD_R)
  const y = (v: number) => PAD_T + (1 - (v - min) / span) * (H - PAD_T - PAD_B)

  const paths = props.series.map(s => ({
    name: s.name,
    color: s.color,
    isBenchmark: s.isBenchmark,
    d: s.values.map((v, i) => `${i === 0 ? 'M' : 'L'} ${x(i).toFixed(1)} ${y(v).toFixed(1)}`).join(' '),
  }))

  // Year ticks: one every ~ (len/months) years, label a handful.
  const years = len / 12
  const tickEvery = years > 12 ? 5 : years > 6 ? 3 : 1
  const ticks: Array<{ x: number, label: number }> = []
  for (let yr = 0; yr <= years; yr += tickEvery) {
    ticks.push({ x: x(Math.min(len - 1, Math.round(yr * 12))), label: props.startYear + yr })
  }

  // y gridlines at min, mid, max
  const yLabels = [min, min + span / 2, max].map(v => ({ y: y(v), label: Math.round(v) }))

  return { paths, ticks, yLabels, max }
})
</script>

<template>
  <div>
    <svg
      v-if="geo"
      :viewBox="`0 0 ${W} ${H}`"
      class="h-72 w-full"
      preserveAspectRatio="none"
    >
      <!-- y gridlines -->
      <line
        v-for="(yl, i) in geo.yLabels"
        :key="i"
        :x1="0"
        :x2="W"
        :y1="yl.y"
        :y2="yl.y"
        stroke="#e4e8ec"
        stroke-width="1"
      />
      <path
        v-for="p in geo.paths"
        :key="p.name"
        :d="p.d"
        fill="none"
        :stroke="p.color"
        :stroke-width="p.isBenchmark ? 1.5 : 2"
        :stroke-dasharray="p.isBenchmark ? '4 3' : '0'"
        stroke-linejoin="round"
        stroke-linecap="round"
      />
    </svg>
    <!-- x year ticks -->
    <div
      v-if="geo"
      class="mt-1 flex justify-between text-xs text-faint"
    >
      <span
        v-for="t in geo.ticks"
        :key="t.label"
      >{{ t.label }}</span>
    </div>
  </div>
</template>
