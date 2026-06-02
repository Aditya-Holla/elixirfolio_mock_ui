<script setup lang="ts">
const props = withDefaults(defineProps<{
  user: object
  subscription: {
    player_id: string | number
    player_name: string
    player_type: string
    created_at: string
    allocations?: object[]
    configuration?: {
      amount?: number
      cash_percentage?: number
    }
  }
}>(), {})

const open = defineModel('open', { type: Boolean, required: true })
const emit = defineEmits(['done', 'close'])

// const { error, data, pending } = useResource(`/users/${props.user?.id}/subscriptions/${props.subscription?.id}`)

// const _subscription = computed(() => data.value?.data)

const allocations = computed(() => {
  if (props.subscription?.player_type === 'group') {
    return []
  }

  return props.subscription?.allocations || []
})

const amount = computed(() => {
  const _amount = Number.parseFloat(props.subscription?.configuration?.amount)

  const formatted = new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
  }).format(_amount)

  return Number.isNaN(_amount) ? '-' : formatted
})

const cashPercentage = computed(() => {
  const _cashPercentage = props.subscription?.configuration?.cash_percentage
  if (_cashPercentage == null) {
    return '-'
  }
  return String(_cashPercentage) + '%'
})

const onClose = (isSuccess: boolean = false) => {
  open.value = false
  emit('close', isSuccess)
}
</script>

<template>
  <UModal
    v-model:open="open"
    title="Details"
    :ui="{ footer: 'justify-end' }"
    :close="{ onClick: () => onClose(false) }"
    :description="subscription?.player_name"
    class="min-w-fit"
  >
    <template #body>
      <div>
        <div class="grid grid-cols-2 gap-y-2 gap-x-8">
          <div class="flex justify-between">
            <strong class="mr-4">Player ID:</strong> <span>{{ subscription?.player_id }}</span>
          </div>
          <div class="flex justify-between">
            <strong class="mr-4">Player Type:</strong> <span>{{ subscription?.player_type }}</span>
          </div>
          <div class="flex justify-between">
            <strong class="mr-4">Amount:</strong> <span>{{ amount }}</span>
          </div>
          <div class="flex justify-between">
            <strong class="mr-4">Cash Percentage:</strong> <span>{{ cashPercentage }}</span>
          </div>
          <div class="flex justify-between">
            <strong class="mr-4">Subscribed On:</strong> <span>{{ subscription?.created_at }}</span>
          </div>
        </div>
      </div>

      <USeparator class="mt-4" />

      <SubscriptionAllocationTable
        :allocations="allocations"
        class="mt-8"
      />
    </template>
  </UModal>
</template>
