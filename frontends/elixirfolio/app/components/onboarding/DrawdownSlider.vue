<script setup lang="ts">
// The drawdown limit control. As the slider moves, two live readouts update: the
// percentage drop the user could sit through, and the dollar floor that implies.
// Reused in onboarding and in Settings.
const props = withDefaults(defineProps<{
  modelValue: number
  baseAmount?: number
}>(), {
  baseAmount: 10000,
})

const emit = defineEmits<{ 'update:modelValue': [value: number] }>()

const value = computed({
  get: () => props.modelValue,
  set: v => emit('update:modelValue', Math.min(40, Math.max(5, Math.round(v)))),
})

const floor = computed(() => Math.round(props.baseAmount * (1 - value.value / 100)))

// Position of the slider thumb as a percent of the track, for the readout chip.
const trackPct = computed(() => ((value.value - 5) / 35) * 100)
</script>

<template>
  <div>
    <div class="flex items-baseline justify-between">
      <div>
        <p class="font-display text-4xl font-medium text-ink">
          -{{ value }}%
        </p>
        <p class="mt-1 text-sm text-soft">
          You could sit through a drop of {{ value }}%.
        </p>
      </div>
      <div class="text-right">
        <p class="font-display text-2xl text-ink">
          {{ money(floor) }}
        </p>
        <p class="mt-1 text-sm text-soft">
          A drop to {{ money(floor) }}.
        </p>
      </div>
    </div>

    <div class="relative mt-6">
      <input
        v-model.number="value"
        type="range"
        min="5"
        max="40"
        step="1"
        class="ef-range w-full"
      >
      <div class="mt-2 flex justify-between text-xs text-faint">
        <span>5%</span>
        <span>40%</span>
      </div>
      <!-- The cliff marker: where the average investor panics. -->
      <div
        class="pointer-events-none absolute -top-1 hidden h-3 w-px bg-loss/50 sm:block"
        :style="{ left: `${((22.5 - 5) / 35) * 100}%` }"
      />
    </div>

    <p class="mt-1 text-right text-[11px] text-faint">
      {{ trackPct >= 50 ? 'Past where most investors give up.' : 'Inside what most investors can hold.' }}
    </p>
  </div>
</template>

<style scoped>
.ef-range {
  appearance: none;
  height: 6px;
  border-radius: 999px;
  background: var(--color-sage-soft);
  outline: none;
}

.ef-range::-webkit-slider-thumb {
  appearance: none;
  width: 24px;
  height: 24px;
  border-radius: 999px;
  background: var(--color-sage);
  border: 3px solid #fff;
  box-shadow: 0 1px 4px rgba(23, 37, 27, 0.25);
  cursor: pointer;
}

.ef-range::-moz-range-thumb {
  width: 24px;
  height: 24px;
  border-radius: 999px;
  background: var(--color-sage);
  border: 3px solid #fff;
  cursor: pointer;
}
</style>
