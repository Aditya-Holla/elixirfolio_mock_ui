<template>
  <div>
    <div>{{ strategyLineup.data }}</div>
  </div>
</template>

<script setup lang="ts">
const props = defineProps({
  strategy: {
    type: Object,
    required: true,
  },
})

const { data: strategyLineup } = useGet(
  `/strategies/${props.strategy.id}/lineup`,
)
</script>
