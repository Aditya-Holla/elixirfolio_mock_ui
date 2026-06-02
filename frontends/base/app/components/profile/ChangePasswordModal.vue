<script setup lang="ts">
const props = withDefaults(defineProps<{
  open: boolean
}>(), {})

const emit = defineEmits(['refresh', 'update:open', 'close'])
const toast = useToast()

const isOpened = computed({
  get() {
    return props.open
  },
  set(isOpen) {
    emit('update:open', isOpen)
  },
})

const onClose = (isSuccess: boolean = false) => {
  isOpened.value = false
  emit('close', isSuccess)
}

const { state, processing, form, submit } = useForm('change-password-form', {
  current_password: null,
  password: null,
  password_confirmation: null,
})

const onConfirm = async () => {
  try {
    await submit('PUT', '/auth/update-password', {
      baseURL: '',
    })
  }
  catch (error) {
    toast.add({ title: 'Error', description: 'Failed to change the password.', color: 'error' })
    return
  }

  toast.add({ title: 'Done', description: 'Password changed successfully.', color: 'success' })

  onClose(true)
}
</script>

<template>
  <UModal
    v-model:open="isOpened"
    title="Change Password"
    description="Update your account password"
    :ui="{ footer: 'justify-end' }"
    :close="{ onClick: () => onClose() }"
  >
    <template #body>
      <UForm
        ref="change-password-form"
        class="space-y-4"
        :state="state"
      >
        <UFormField
          label="Current Password"
          name="current_password"
        >
          <UInput
            v-model="state.current_password"
            type="password"
          />
        </UFormField>

        <UFormField
          label="Password"
          name="password"
        >
          <UInput
            v-model="state.password"
            type="password"
          />
        </UFormField>

        <UFormField
          label="Confirm Password"
          name="password_confirmation"
        >
          <UInput
            v-model="state.password_confirmation"
            type="password"
          />
        </UFormField>
      </UForm>
    </template>

    <template #footer>
      <div class="flex gap-2">
        <UButton
          color="neutral"
          variant="subtle"
          label="Cancel"
          @click="onClose()"
        />
        <UButton
          label="Confirm"
          :loading="processing"
          @click="onConfirm"
        />
      </div>
    </template>
  </UModal>
</template>
