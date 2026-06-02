<script setup lang="ts">
const props = withDefaults(defineProps<{

  user: object
  subscriptions: object[]
}>(), {})

const open = defineModel('open', { type: Boolean, required: true })
const emit = defineEmits(['done', 'close'])
const toast = useToast()
const { state, processing, submit } = useForm('add-subscriptions-form', {
  subscriptions: props.subscriptions,
  configuration: {
    cash_percentage: null,
    amount: null,
  },
})

const columnPinning = ref({
  left: ['id', 'name'],
})

const columns: TableColumn<T>[] = [
  {
    accessorKey: 'name',
    header: 'Name',
  },
  {
    accessorKey: 'player_type',
    header: 'Type',
  },
]

const onClose = (isSuccess: boolean = false) => {
  open.value = false
  emit('close', isSuccess)
}

const onSubmit = async () => {
  try {
    await submit('PUT', `/users/${props.user?.id}/subscriptions`)
  }
  catch {
    toast.add({ title: 'Error', description: 'Failed to add.', color: 'error' })
    return
  }

  emit('done')
  onClose(true)
  toast.add({ title: 'Added', description: 'Successfully added.', color: 'success' })
}
</script>

<template>
  <UModal
    v-model:open="open"
    title="Confirmation"
    :ui="{ footer: 'justify-end' }"
    :close="{ onClick: () => onClose(false) }"
    class="max-w-fit"
  >
    <template #body>
      <UForm
        ref="add-subscriptions-form"

        :state="state"
      >
        <div>
          <strong>Subscriptions</strong>
          <UTable
            ref="entitiesTableRef"
            :column-pinning="columnPinning"
            :loading="processing"
            sticky
            class="flex-1 max-h-[520px] mt-4"
            :data="subscriptions"
            :columns="columns"
          />
        </div>

        <div class="space-y-4 mt-8">
          <strong>Configuration</strong>
          <UFormField
            label="Amount"
            name="amount"
            class="mt-4"
          >
            <UInput v-model="state.configuration.amount" />
          </UFormField>

          <UFormField
            label="Cash Percentage"
            name="cash_percentage"
          >
            <UInput v-model="state.configuration.cash_percentage" />
          </UFormField>
        </div>
      </UForm>
    </template>

    <template #footer>
      <div class="space-x-4">
        <UButton
          color="neutral"
          label="Cancel"
          @click="() => onClose(false)"
        />
        <UButton
          label="Confirm"
          :loading="processing"
          @click="onSubmit"
        />
      </div>
    </template>
  </UModal>
</template>
