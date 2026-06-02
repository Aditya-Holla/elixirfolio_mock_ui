<template>
  <div class="flex items-center space-x-4">
    <div>
      <UIcon
        :name="icon"
        class="text-5xl text-secondary-500"
      />
    </div>
    <div class="text-base">
      <slot />
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps({
  icon: {
    type: String,
    required: true,
  },
})
</script>
