<template>
  <UCheckbox
    v-bind="$attrs"
    v-model="model"
  />
</template>

<script setup lang="ts">
const model = defineModel<boolean>('checked', { default: false })
</script>
