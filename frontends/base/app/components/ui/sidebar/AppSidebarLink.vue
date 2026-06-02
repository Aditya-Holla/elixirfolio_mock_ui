<script setup lang="ts">
defineProps<{
  link: SidebarLink
  isExpanded?: boolean
}>()
</script>

<template>
  <ULink
    :to="link.to"
    :exact="false"
    class="flex items-center hover:bg-accented py-3 transition-all duration-150 rounded-lg"
    active-class="bg-accented text-toned font-bold"
    inactive-class="text-dimmed"
    :class="isExpanded ? 'px-4 space-x-2' : 'justify-center'"
  >
    <UIcon
      :name="link.icon"
      class="size-5"
    />
    <span class="text-info" />
    <span
      class="transition delay-100 duration-150 whitespace-nowrap"
      :class="isExpanded ? 'inline opacity-100' : 'hidden opacity-0'"
    >{{ link.label }}</span>
  </ULink>
</template>

<style scoped>

</style>
