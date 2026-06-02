<script setup lang="ts">
defineOptions({
  inheritAttrs: false,
})

const colorMode = useColorMode()

const isDark = computed({
  get: () => colorMode.value === 'dark',
  set: () => colorMode.preference = colorMode.value === 'dark' ? 'light' : 'dark',
})
</script>

<template>
  <ClientOnly>
    <UButton
      :icon="isDark ? 'i-lucide-moon' : 'i-lucide-sun'"
      v-bind="$attrs"
      variant="ghost"
      color="neutral"
      class="cursor-pointer transition-all duration-300"
      @click="isDark = !isDark"
    />
  </ClientOnly>
</template>

<style scoped>

</style>
