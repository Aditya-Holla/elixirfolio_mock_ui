<script setup lang="ts">
const props = defineProps<{
  values: number[]
  maxScale: number
  trackMin?: number
  trackMax?: number
  isPercentage?: boolean
  multiplier?: number
  barColor?: string
}>()

const mult = computed(() => props.multiplier ?? 1)

const fmt = (v: number) => {
  const s = (v * mult.value).toFixed(2)
  return props.isPercentage ? `${s}%` : s
}

const toPos = (v: number) => {
  const s = v * mult.value
  if (props.trackMin !== undefined && props.trackMax !== undefined) {
    const lo = props.trackMin * mult.value
    const hi = props.trackMax * mult.value
    if (hi === lo) return 0
    return Math.max(0, Math.min(100, (s - lo) / (hi - lo) * 100))
  }
  return Math.min(Math.abs(s) / props.maxScale * 100, 100)
}

const isRange = computed(() => props.values.length > 1)
const minVal = computed(() => Math.min(...props.values))
const maxVal = computed(() => Math.max(...props.values))
const posA = computed(() => toPos(minVal.value))
const posB = computed(() => toPos(maxVal.value))
</script>

<template>
  <div class="flex items-center gap-1.5 text-xs tabular-nums">
    <span class="w-12 text-right shrink-0">{{ values.length ? fmt(minVal) : '' }}</span>

    <div class="relative h-1.5 flex-1 min-w-14 rounded-full bg-gray-200 dark:bg-gray-700">
      <template v-if="values.length">
        <div
          v-if="isRange"
          class="absolute h-full rounded-full"
          :class="barColor ?? 'bg-emerald-500'"
          :style="{ left: `${Math.min(posA, posB)}%`, width: `${Math.abs(posB - posA)}%` }"
        />
        <div
          v-else
          class="absolute w-2 h-2 rounded-full -translate-x-1/2"
          :class="barColor ?? 'bg-emerald-500'"
          :style="{ left: `${toPos(values[0])}%`, top: '-1px' }"
        />
      </template>
    </div>

    <span class="w-12 shrink-0">{{ values.length ? fmt(maxVal) : '' }}</span>
  </div>
</template>
