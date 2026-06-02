<template>
  <div>
    <div
      class="flex flex-col justify-between space-y-4 lg:flex-row lg:items-center lg:space-y-0"
    >
      <div class="flex items-center space-x-4">
        <img
          v-if="imgSrc"
          :src="imgSrc"
          class="h-8"
        >
        <UIcon
          v-else
          :name="icon"
          class="text-4xl lg:text-5xl text-secondary-500"
          :class="iconClass"
        />
        <h1 class="text-xl lg:text-2xl font-bold">
          {{ title }}
        </h1>
      </div>
      <slot name="headerAdditional" />
    </div>

    <ExpandableTextView
      is-collapse-only-mobile-view
      class="mt-8 space-y-4"
    >
      <slot name="description" />
    </ExpandableTextView>
  </div>
</template>

<script setup lang="ts">
import ExpandableTextView from '~/components/app/ui/ExpandableTextView.vue'

defineProps({
  title: {
    type: String,
    required: true,
  },
  imgSrc: {
    type: String,
    default: null,
  },
  icon: {
    type: String,
    default: 'i-lucide-layout-grid',
  },
  iconClass: {
    type: String,
    default: null,
  },
})
</script>
