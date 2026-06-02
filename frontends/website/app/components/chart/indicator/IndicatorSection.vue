<template>
  <IndicatorTableView
    v-if="viewType === 'list'"
    :indicators="indicators"
    :fixed-count="fixedCount"
    @remove="emit('remove', $event)"
  />
  <IndicatorCardView
    v-else
    :indicators="indicators"
    :fixed-count="fixedCount"
    @remove="emit('remove', $event)"
  />
</template>

<script setup lang="ts">
withDefaults(defineProps<{
  indicators: Indicator[]
  viewType?: 'list' | 'grid'
  fixedCount?: number
}>(), {
  viewType: 'list',
  fixedCount: 2,
})

const emit = defineEmits(['remove'])
</script>
