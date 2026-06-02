<script setup lang="ts">
withDefaults(defineProps<{
  title?: string
  subtitle?: string
}>(), {
  title: 'Darwin is crunching numbers',
  subtitle: 'Please wait for optimization to finish.',
})
</script>

<template>
  <VueModal
    disable-actions
    :dismissible="false"
    hide-close-button
    :ui="{ body: 'm-4' }"
  >
    <div class="flex flex-col items-center justify-center">
      <UIcon
        name="i-lucide-cpu"
        class="size-16 text-secondary-500"
      />
      <h3 class="mt-4 text-center text-xl font-bold">
        {{ title }}
      </h3>
      <p class="mt-4 text-center">
        {{ subtitle }}
      </p>

      <UProgress
        animation="swing"
        class="mt-8"
      />
    </div>
  </VueModal>
</template>
