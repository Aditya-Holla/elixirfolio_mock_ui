<script setup lang="ts">
const isDisclaimerModalVisible = ref(false)
</script>

<template>
  <img
    v-bind="$attrs"
    src="/partners/ai-alpha-logo.png"
    class="cursor-pointer"
    @click="isDisclaimerModalVisible=true"
  >

  <AIAlphaDisclaimerModal
    v-model:open="isDisclaimerModalVisible"
  />
</template>
