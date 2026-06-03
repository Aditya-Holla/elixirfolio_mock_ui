<script setup lang="ts">
// A flat surface with a hairline border and generous radius. The base building
// block for the editorial layout. `tone` switches between paper-white and the
// dark forest surface used for the handoff and KPI accents.
withDefaults(defineProps<{
  tone?: 'card' | 'card-2' | 'forest'
  padded?: boolean
}>(), {
  tone: 'card',
  padded: true,
})
</script>

<template>
  <div
    class="rounded-[14px] border"
    :class="[
      tone === 'forest'
        ? 'border-forest-2 bg-forest text-white/90'
        : tone === 'card-2'
          ? 'border-hairline bg-card-2'
          : 'border-hairline bg-card',
      padded ? 'p-5' : '',
    ]"
  >
    <slot />
  </div>
</template>
