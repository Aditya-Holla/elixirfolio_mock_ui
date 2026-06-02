<template>
  <span
    v-if="show"
    :class="classes"
  >{{ value }}%</span>
  <span v-else>-</span>
</template>

<script setup lang="ts">
const props = defineProps({
  value: {
    required: true,
    validator(value) {
      if (value == null) {
        return true
      }
      return ['string', 'number', 'undefined'].includes(typeof value)
    },
  },
})

const show = computed(() => {
  if (props.value == 0) {
    return true
  }

  return props.value
})

const classes = computed(() => {
  if (props.value == 0) {
    return 'text-gray-500'
  }

  return props.value > 0 ? 'text-green-600' : 'text-red-600'
})
</script>
