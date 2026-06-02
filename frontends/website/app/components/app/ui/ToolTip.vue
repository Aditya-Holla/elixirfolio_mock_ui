<script setup lang="ts">
withDefaults(defineProps<{
  icon?: string | null
  message?: string
}>(), {
  icon: 'i-lucide-info',
})

const isTouchDevice = useMediaQuery('(hover: none)')
</script>

<template>
  <div class="flex items-center space-x-2">
    <slot name="label" />
    <UPopover
      arrow
      :mode="isTouchDevice ? 'click' : 'hover'"
      :ui="{ content: 'w-86' }"
    >
      <slot name="customToggle">
        <UIcon
          v-if="icon"
          :name="icon"
          class="cursor-pointer text-slate-400 transition-all duration-300 hover:text-blue-500"
        />
      </slot>
      <template #content>
        <div class="border-t-4 border-orange-500 p-4 text-sm leading-normal text-slate-600">
          <slot>{{ message }}</slot>
        </div>
      </template>
    </UPopover>
  </div>
</template>
