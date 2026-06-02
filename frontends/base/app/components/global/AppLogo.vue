<script setup lang="ts">
withDefaults(defineProps<{
  url?: string
  minimized?: boolean
  imgClass?: string
}>(), {
  url: '/',
  minimized: false,
  imgClass: 'h-10',
})
</script>

<template>
  <NuxtLink
    :to="url"
    class="flex items-center"
  >
    <img
      v-if="!minimized"
      src="/MSD-logo.png"
      alt="MyStockDNA"
      :class="[imgClass, 'w-auto']"
    >

    <span
      v-else
      class="font-bold"
    >M</span>
  </NuxtLink>
</template>
