<script setup lang="ts">
const props = defineProps<{
  data: object
}>()

const classes = computed(() => {
  const levels = {
    1: 'text-5xl',
    2: 'text-4xl',
    3: 'text-3xl',
    4: 'text-2xl',
    5: 'text-xl',
    6: 'text-base',
  }

  return levels[props.data.level]
})
</script>

<template>
  <component
    :is="`h${data.level}`"
    class="font-bold"
    :class="classes"
    v-html="data.text"
  />
</template>
