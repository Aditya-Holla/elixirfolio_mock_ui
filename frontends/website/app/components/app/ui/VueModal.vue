<template>
  <UModal
    v-model:open="open"
    :close="closeButton"
    :ui="{ footer: 'justify-end', content: 'lg:min-w-fit' }"
  >
    <template
      v-if="$slots.title"
      #title
    >
      <slot name="title" />
    </template>

    <template #body>
      <slot />
    </template>

    <template
      v-if="!disableActions"
      #footer="{ close: closeModal }"
    >
      <slot name="actions">
        <div class="flex justify-end items-center gap-2">
          <UButton
            color="neutral"
            variant="ghost"
            :label="buttonText?.cancel || 'Cancel'"
            @click="onCancel"
          />
          <UButton
            :color="action === 'destructive' ? 'error' : 'primary'"
            :loading="processing"
            :label="buttonText?.confirm || 'Submit'"
            :icon="confirmIcon"
            @click="emit('confirm', closeModal)"
          />
        </div>
      </slot>
    </template>
  </UModal>
</template>

<script setup lang="ts">
interface ButtonText {
  confirm?: string
  cancel?: string
}

const props = withDefaults(defineProps<{
  buttonText?: ButtonText
  disableActions?: boolean
  action?: 'destructive' | null
  processing?: boolean
  hideCloseButton?: boolean
  confirmIcon?: string
}>(), {
  buttonText: () => ({ confirm: 'Submit', cancel: 'Cancel' }),
  disableActions: false,
  action: null,
  processing: false,
  hideCloseButton: false,
  confirmIcon: undefined,
})

const open = defineModel({ type: Boolean })
const emit = defineEmits(['confirm', 'close'])

const closeButton = computed(() => {
  if (props.hideCloseButton) return false
  return {
    onClick: () => {
      open.value = false
      emit('close')
    },
  }
})

const onCancel = () => {
  open.value = false
  emit('close')
}
</script>
