<script setup lang="ts">
defineProps<{
  partner: {
    title: string
    image: string
    name: string
    info: string
    link: string
    imageClass?: string
    dedicatedPage?: string

  }
}>()
</script>

<template>
  <UCard
    class="relative duration-200 ease-in-out hover:scale-110 shadow-lg"
    :ui="{ root: 'overflow-hidden', body: 'flex flex-col justify-between h-50 lg:h-70' }"
  >
    <div class="text-center">
      {{ partner.title }}
    </div>

    <div class="flex flex-1 flex-col items-center justify-center">
      <img
        :src="partner.image"
        class="mt-4 w-1/2"
        :class="partner?.imageClass ?? 'lg:w-[80%]'"
      >
    </div>

    <div class="absolute h-full w-full flex flex-col backdrop-blur-xl ease-out duration-200 p-4 opacity-0 bg-neutral-50/70 hover:opacity-100 bottom-0 left-0">
      <p class="text-center font-bold">
        {{ partner.name }}
      </p>
      <div class="overflow-y-auto flex-grow">
        <p class="text-gray-700 text-sm">
          {{ partner.info }}
        </p>
      </div>

      <div class="flex space-x-2 mt-2">
        <ULink
          :to="partner.link"
          target="_blank"
          class="flex"
        >
          <UIcon
            name="i-lucide-link"
            class="size-4 text-info-500 hover:text-info-300"
          />
        </ULink>

        <ULink
          v-if="partner?.dedicatedPage"
          :to="partner.dedicatedPage"
          target="_blank"
          class="flex"
        >
          <UIcon
            name="i-lucide-bar-chart-3"
            class="text-gray-500 hover:text-gray-300"
          />
        </ULink>
      </div>
    </div>
  </UCard>
</template>
