<script setup lang="ts">
// The risk profile selector: a deliberate, explained choice from Conservative to
// Aggressive Growth. Each option states the drop to expect, so the decision is
// honest. v-model holds the profile key.
import { RISK_PROFILES } from '~/stores/riskProfile'

const props = defineProps<{ modelValue: string, baseAmount?: number }>()
const emit = defineEmits<{ 'update:modelValue': [value: string] }>()

const select = (key: string) => emit('update:modelValue', key)

const dropFloor = (drop: number) => {
  const base = props.baseAmount || 10000
  return Math.round(base * (1 - drop / 100))
}
</script>

<template>
  <div class="space-y-2.5">
    <button
      v-for="p in RISK_PROFILES"
      :key="p.key"
      type="button"
      class="flex w-full gap-3 rounded-xl border p-4 text-left transition-colors"
      :class="modelValue === p.key ? 'border-sage bg-sage-soft/50' : 'border-hairline hover:border-sage/50'"
      @click="select(p.key)"
    >
      <span
        class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border"
        :class="modelValue === p.key ? 'border-sage bg-sage' : 'border-hairline'"
      >
        <span
          v-if="modelValue === p.key"
          class="size-2 rounded-full bg-white"
        />
      </span>
      <span class="min-w-0 flex-1">
        <span class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
          <span class="font-semibold text-ink">{{ p.label }}</span>
          <span class="ef-label">Worst drop about {{ p.typicalDrop }}%</span>
        </span>
        <span class="mt-0.5 block text-sm font-medium text-sage-deep">{{ p.tagline }}</span>
        <span class="mt-1.5 block text-sm leading-relaxed text-soft">{{ p.detail }}</span>
        <span class="mt-1.5 block text-xs text-faint">
          On {{ money(baseAmount || 10000) }}, a worst-case drop to about {{ money(dropFloor(p.typicalDrop)) }}.
        </span>
      </span>
    </button>
  </div>
</template>
