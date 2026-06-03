<script setup lang="ts">
// A small two-letter role chip (GS / IA / DP / AS), v0.6 style. Pass a player;
// the role is derived from its offense/defense. `withLabel` shows the full name.
const props = defineProps<{
  player: Pick<Player, 'offensive_contribution' | 'defensive_contribution'>
  withLabel?: boolean
}>()

const role = computed(() => useAssetRole().role(props.player))
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5"
    :title="role.label"
  >
    <span
      class="ef-num rounded px-1.5 py-0.5 text-[10px] font-semibold tracking-wide"
      :class="role.badgeClass"
    >{{ role.key }}</span>
    <span
      v-if="withLabel"
      class="text-xs text-soft"
    >{{ role.label }}</span>
  </span>
</template>
