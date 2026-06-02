<template>
  <div
    class="flex items-center gap-1.5 border-t px-4 py-2 text-xs"
    :class="styles.wrapper"
  >
    <UIcon
      :name="styles.icon"
      class="h-3.5 w-3.5 shrink-0"
      :class="styles.iconColor"
    />
    <span v-if="message">{{ message }}</span>
    <slot v-else />
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{
  type: 'info' | 'warning' | 'error'
  message?: string
}>()

const styleMap = {
  info: {
    wrapper: 'border-blue-100 bg-blue-50/60 text-blue-700',
    icon: 'i-lucide-info',
    iconColor: 'text-blue-500',
  },
  warning: {
    wrapper: 'border-amber-100 bg-amber-50/60 text-amber-700',
    icon: 'i-lucide-alert-triangle',
    iconColor: 'text-amber-500',
  },
  error: {
    wrapper: 'border-error-100 bg-error-50 text-error-700',
    icon: 'i-lucide-triangle-alert',
    iconColor: 'text-error-500',
  },
}

const styles = computed(() => styleMap[props.type])
</script>
