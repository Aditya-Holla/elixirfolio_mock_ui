<script setup lang="ts">
const props = withDefaults(defineProps<{
  user: object
}>(), {})

const toast = useToast()
const emit = defineEmits(['refresh'])

const { state, processing, submit } = useForm('user-setting-form', {
  view_custom_allocations: props.user?.settings?.view_custom_allocations || false,
  view_umai_portfolios: props.user?.settings?.view_umai_portfolios || false,
  send_allocation_email: props.user?.settings?.send_allocation_email || false,
  trading_access_enabled: props.user?.settings?.trading_access_enabled || false,
})

const _state = ref(Object.assign({}, state.value))

const isStateChanged = computed(() => JSON.stringify(state.value) === JSON.stringify(_state.value))

const onSubmit = async () => {
  try {
    await submit('POST', `/users/${props.user?.id}/settings`)
  }
  catch (error) {
    toast.add({ title: 'Error', description: 'Failed to save the settings.', color: 'error' })
    return
  }

  emit('refresh')
  toast.add({ title: 'Done', description: 'Setting updated successfully.', color: 'success' })
  _state.value = Object.assign({}, state.value)
}
</script>

<template>
  <div class="space-y-4">
    <UForm
      ref="user-setting-form"
      class="space-y-4"
      :state="state"
    >
      <USwitch
        v-model="state.view_umai_portfolios"
        checked-icon="i-lucide-check"
        size="xl"
        label="View UMAI Portfolios"
        description="If this setting is enabled, then this user can view the UMAI portfolios."
      />
      <USwitch
        v-model="state.view_custom_allocations"
        checked-icon="i-lucide-check"
        size="xl"
        label="View Custom Allocations"
        description="If this setting is enabled, then this user can view the custom darwin allocations."
      />
      <USwitch
        v-model="state.send_allocation_email"
        checked-icon="i-lucide-check"
        size="xl"
        label="Send Allocation Email"
        description="If this setting is enabled, then this user can get darwin allocations email report."
      />
      <USwitch
        v-model="state.trading_access_enabled"
        checked-icon="i-lucide-check"
        size="xl"
        label="Trading Access"
        description="If this setting is enabled, then this user has access to place trades."
      />
    </UForm>

    <UButton
      class="mt-8"
      :disabled="isStateChanged"
      label="Save"
      :loading="processing"
      @click="onSubmit"
    />
  </div>
</template>
