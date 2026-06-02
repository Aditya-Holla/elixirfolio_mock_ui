<script setup lang="ts">
defineProps<{
  data: object
}>()
</script>

<template>
  <p v-html="data.text" />
</template>
