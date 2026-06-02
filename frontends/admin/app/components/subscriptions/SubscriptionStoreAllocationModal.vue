<script setup lang="ts">
import type { SelectItem } from '@nuxt/ui'

const props = withDefaults(defineProps<{
  user: object
}>(), {})

const open = defineModel('open', { type: Boolean, required: true })
const emit = defineEmits(['done', 'close'])
const toast = useToast()

const items = ref<SelectItem[]>([
  {
    label: 'Daily',
    value: 'daily',
  },
  {
    label: 'Weekly',
    value: 'weekly',
  },
  {
    label: 'Monthly',
    value: 'monthly',
  },
  {
    label: 'Quarterly',
    value: 'quarterly',
  },
])

const { state, processing, submit } = useForm('subscriptions-store-allocation-form', {
  frequency: null,
})

const reset = () => {
  state.value['frequency'] = null
}

const onClose = (isSuccess: boolean = false) => {
  open.value = false
  reset()
  emit('close', isSuccess)
}

const onStoreAllocation = async () => {
  try {
    await submit('POST', `/user-subscriptions-allocations`)
  }
  catch {
    toast.add({ title: 'Error', description: 'Failed to store the allocation.', color: 'error' })
    return
  }

  emit('done')
  onClose(true)
  toast.add({ title: 'Success', description: 'Allocation successfully stored.', color: 'success' })
}
</script>

<template>
  <UModal
    v-model:open="open"
    title="Store Allocation"
    :close="{ onClick: () => onClose(false) }"
  >
    <template #body>
      <UForm
        ref="subscriptions-store-allocation-form"
        :state="state"
      >
        <UFormField
          label="Frequency"
          required
        >
          <USelect
            v-model="state.frequency"
            :items="items"
            class="min-w-50"
          />
        </UFormField>
      </UForm>
    </template>

    <template #footer>
      <div class="w-full flex justify-between items-center">
        <div class="space-x-4">
          <UButton
            color="neutral"
            label="Cancel"
            @click="() => onClose(false)"
          />
          <UButton
            label="Done"
            :loading="processing"
            :disabled="state?.frequency == null"
            @click="onStoreAllocation"
          />
        </div>
      </div>
    </template>
  </UModal>
</template>
