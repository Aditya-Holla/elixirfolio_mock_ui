<script setup lang="ts">
const props = withDefaults(defineProps<{
  title?: string
  message?: string
  buttonLabel?: string
  buttonIcon?: string
}>(), {
  title: 'Confirm Delete',
  buttonLabel: 'Delete',
  message: 'Are you sure you want to delete?',
  buttonIcon: 'i-lucide-trash',
})
const emit = defineEmits(['close'])

const onClose = () => {
  emit('close', false)
}
</script>

<template>
  <UModal
    v-bind="$attrs"
    :title="title"
    description="This action cannot be undone"
    :ui="{ footer: 'justify-end' }"
    :close="{ onClick: onClose }"
  >
    <template #body>
      <span>{{ message }}</span>
    </template>

    <template #footer>
      <div class="flex gap-2">
        <UButton
          color="neutral"
          label="Cancel"
          @click="onClose"
        />
        <UButton
          :label="buttonLabel"
          color="error"
          :icon="buttonIcon"
          @click="emit('close', true)"
        />
      </div>
    </template>
  </UModal>
</template>
