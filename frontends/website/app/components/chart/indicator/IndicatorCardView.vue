<template>
  <div class="flex flex-wrap gap-2">
    <div
      v-for="(indicator, index) in indicators"
      :key="indicator.name"
      class="flex rounded-sm border pr-2 text-xs"
    >
      <div
        class="h-full w-1 rounded-sm"
        :style="{ backgroundColor: indicator.color }"
      />
      <div class="px-4 py-2">
        <div class="font-bold">
          {{ indicator.name }}
        </div>
        <div v-if="indicator.cagr !== null">
          <div class="mt-2 flex justify-between space-x-4">
            <span>CAGR:</span> <span> {{ indicator.cagr }}</span>
          </div>
          <div class="flex justify-between space-x-4">
            <span>Std. Deviation:</span>
            <span> {{ indicator.standardDeviation }}</span>
          </div>
          <div class="flex justify-between space-x-4">
            <span>Peak Draw-Down:</span>
            <span> {{ indicator.peakDrawDown }}</span>
          </div>
          <div class="flex justify-between space-x-4">
            <span>Sharpe Ratio:</span>
            <span> {{ indicator.sharpeRatio }}</span>
          </div>
          <div class="flex justify-between space-x-4">
            <span>MAR Ratio:</span> <span> {{ indicator.marRatio }}</span>
          </div>
        </div>
        <div
          v-else
          class="mt-2 text-red-500"
        >
          Data not available.
        </div>
      </div>
      <UButton
        v-if="index >= fixedCount"
        variant="ghost"
        size="sm"
        icon="i-lucide-x"
        @click.stop="emit('remove', index)"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
withDefaults(defineProps<{
  indicators: Indicator[]
  fixedCount?: number
}>(), {
  fixedCount: 2,
})

const emit = defineEmits(['remove'])
</script>
