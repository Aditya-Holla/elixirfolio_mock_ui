<script setup lang="ts">
// A tiny inline sparkline for inspo cards. Green when trending up, red when down.
const props = defineProps<{ values: number[], up?: boolean }>()

const W = 120
const H = 36

const path = computed(() => {
  const v = props.values
  if (v.length < 2) return ''
  const min = Math.min(...v)
  const max = Math.max(...v)
  const span = max - min || 1
  const x = (i: number) => (i / (v.length - 1)) * W
  const y = (val: number) => 2 + (1 - (val - min) / span) * (H - 4)
  return v.map((val, i) => `${i === 0 ? 'M' : 'L'} ${x(i).toFixed(1)} ${y(val).toFixed(1)}`).join(' ')
})

const stroke = computed(() => (props.up ? '#4f9d5a' : '#bb4a38'))
</script>

<template>
  <svg
    :viewBox="`0 0 ${W} ${H}`"
    class="h-9 w-full"
    preserveAspectRatio="none"
  >
    <path
      :d="path"
      fill="none"
      :stroke="stroke"
      stroke-width="1.75"
      stroke-linejoin="round"
      stroke-linecap="round"
    />
  </svg>
</template>
