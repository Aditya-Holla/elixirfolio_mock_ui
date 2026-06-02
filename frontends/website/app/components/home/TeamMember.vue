<template>
  <div class="flex flex-col items-center">
    <div class="relative z-10">
      <div
        class="h-36 w-36 rounded-full border-4 border-white bg-cover bg-top bg-no-repeat shadow-lg ring-4 ring-primary/20"
        :style="{
          backgroundImage: `url(${image})`,
        }"
      />
    </div>

    <div
      class="-mt-18 flex w-full flex-col rounded-2xl border border-gray-200 bg-white px-8 pt-22 pb-8 shadow-md"
    >
      <div class="flex flex-col items-center gap-1 text-center">
        <h3 class="text-xl font-semibold text-gray-900">
          {{ name }}
        </h3>
        <span class="text-xs font-medium tracking-wide text-primary uppercase">{{ designation }}</span>
        <slot name="social-links" />
      </div>

      <div class="my-5 mx-auto h-1 w-30 bg-linear-to-r from-transparent via-secondary to-transparent" />

      <div class="space-y-3 text-sm leading-relaxed text-gray-600">
        <slot />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps({
  image: {
    type: String,
    required: true,
  },
  name: {
    type: String,
    required: true,
  },
  designation: {
    type: String,
    required: true,
  },
})
</script>
