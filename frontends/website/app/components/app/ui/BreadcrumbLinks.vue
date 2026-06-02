<template>
  <ol class="flex gap-2 text-sm">
    <li
      v-for="(link, index) in links"
      :key="link.name"
      :class="{ 'text-gray-700': link.to }"
      class="space-x-2 flex items-center"
    >
      <RouterLink
        v-if="link.to"
        :to="link.to"
        class="border-blue-500 font-bold transition-all duration-300 hover:text-blue-600"
      >
        {{ link.name }}
      </RouterLink>
      <span
        v-else
        class="text-gray-500"
      >{{ link.name }}</span>
      <UIcon
        v-if="index !== links.length - 1"
        name="i-lucide-chevron-right"
        class="text-gray-400"
      />
    </li>
  </ol>
</template>

<script setup lang="ts">
defineProps({
  links: {
    type: Array,
    required: true,
  },
})
</script>
