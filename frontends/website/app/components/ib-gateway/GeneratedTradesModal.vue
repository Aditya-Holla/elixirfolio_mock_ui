<script setup lang="ts">
const props = defineProps<{
  trades: object[]
  userId: number | null
  connectionId: number | null
  accountId: number | null
  netLiquidation?: number
  loading?: boolean
  connected?: boolean
  tradeEndpoint?: string
}>()

const open = defineModel('open', { type: Boolean, required: true })
const emit = defineEmits(['success', 'close'])

const toast = useToast()
const placingTrades = ref(false)
const isConfirmOpen = ref(false)
const { isOpen: isComplianceOpen, requireAcknowledgement: requireCompliance, acknowledge: acknowledgeCompliance } = useTradingCompliance()

// Local reactive copy of trades so quantity ↔ allocation % stay in sync
const localTrades = ref<object[]>([])

const totalTradeAmount = computed(() =>
  localTrades.value.reduce((sum, t) => sum + (t.quantity ?? 0) * (t.latest_price ?? 0), 0),
)

const totalAllocationPercent = computed(() =>
  localTrades.value.reduce((sum, t) => sum + (t.scaled_allocation ?? 0), 0) * 100,
)

const formatCurrency = (value: number) =>
  new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value)

watch(() => props.trades, (incoming) => {
  localTrades.value = incoming.map(t => ({ ...t }))
}, { immediate: true })

const handleQuantityUpdate = (index: number, quantity: number) => {
  const trade = localTrades.value[index]
  if (!trade) return
  const netLiq = props.netLiquidation ?? 0
  const targetQuantity = trade.action === 'BUY'
    ? trade.current_quantity + quantity
    : trade.current_quantity - quantity
  const scaledAllocation = netLiq > 0 && trade.latest_price > 0
    ? (targetQuantity * trade.latest_price) / netLiq
    : trade.scaled_allocation
  localTrades.value[index] = { ...trade, quantity, target_quantity: targetQuantity, scaled_allocation: scaledAllocation }
}

const handleAllocationUpdate = (index: number, allocation: number) => {
  const trade = localTrades.value[index]
  if (!trade) return
  const netLiq = props.netLiquidation ?? 0
  const targetQuantity = trade.latest_price > 0
    ? Math.floor((allocation * netLiq) / trade.latest_price)
    : trade.target_quantity
  const difference = targetQuantity - trade.current_quantity
  localTrades.value[index] = {
    ...trade,
    scaled_allocation: allocation,
    target_quantity: targetQuantity,
    quantity: Math.abs(difference),
    action: difference >= 0 ? 'BUY' : 'SELL',
  }
}

const onPlaceTradesClick = () => {
  requireCompliance(() => {
    isConfirmOpen.value = true
  })
}

const onConfirm = () => {
  isConfirmOpen.value = false
  placeTrades()
}

// Place trades
const placeTrades = async () => {
  if (!props.tradeEndpoint && (!props.userId || !props.connectionId || !props.accountId)) {
    console.error('User ID, connection ID or account ID not available')
    return
  }

  if (localTrades.value.length === 0) {
    toast.add({
      title: 'No Trades',
      description: 'No trades available to place.',
      color: 'warning',
    })
    return
  }

  const endpoint = props.tradeEndpoint
    ?? `/ib-users/${props.userId}/connections/${props.connectionId}/accounts/${props.accountId}/place-trades`

  placingTrades.value = true
  try {
    const { data, error } = await usePost(endpoint, {
      trades: localTrades.value,
    })

    if (!error && data) {
      const tradesCount = data.trades_count || data.data?.trades_count || 0

      toast.add({
        title: 'Trades Placed Successfully',
        description: `${tradesCount} trade(s) have been placed successfully`,
        color: 'success',
      })

      emit('success', data)
      open.value = false
    }
    else {
      console.error('Error placing trades:', error)
      toast.add({
        title: 'Error',
        description: 'Failed to place trades. Please try again.',
        color: 'error',
      })
    }
  }
  catch (err) {
    console.error('Failed to place trades:', err)
    toast.add({
      title: 'Error',
      description: 'Failed to place trades. Please try again.',
      color: 'error',
    })
  }
  finally {
    placingTrades.value = false
  }
}

const onClose = () => {
  if (placingTrades.value) {
    return // Prevent closing while placing trades
  }
  open.value = false
  emit('close')
}
</script>

<template>
  <UModal
    v-model:open="open"
    title="Generated Trades"
    description="Review the generated trade orders"
    :ui="{
      footer: 'justify-end',
      content: 'max-w-4xl',
      overlay: 'bg-black/75',
    }"
    :close="{ onClick: onClose }"
    :prevent-close="placingTrades"
  >
    <template #body>
      <div class="space-y-4">
        <!-- Loading State -->
        <div
          v-if="loading"
          class="flex flex-col items-center justify-center py-12"
        >
          <UIcon
            name="i-lucide-loader-circle"
            class="size-12 text-blue-500 animate-spin mb-4"
          />
          <p class="text-gray-600 font-medium">
            Generating trades...
          </p>
          <p class="text-sm text-gray-500 mt-1">
            Please wait while we calculate the trades
          </p>
        </div>

        <!-- Trades Content -->
        <template v-else>
          <div class="flex items-center justify-between">
            <div class="text-sm text-gray-500">
              {{ localTrades.length }} trade(s) generated
            </div>
            <div class="text-sm font-medium text-highlighted">
              Total: <span class="font-semibold">{{ formatCurrency(totalTradeAmount) }}</span>
              <span class="text-gray-500 ml-1">({{ totalAllocationPercent.toFixed(2) }}%)</span>
            </div>
          </div>

          <TradesList
            :trades="localTrades"
            :loading="false"
            editable
            @update-quantity="handleQuantityUpdate"
            @update-allocation="handleAllocationUpdate"
          />

          <div class="flex justify-end gap-3 pt-4 border-t">
            <UButton
              type="button"
              color="neutral"
              variant="outline"
              :disabled="placingTrades"
              @click="onClose"
            >
              Cancel
            </UButton>

            <UTooltip
              :text="!tradeEndpoint && connected === false ? 'Connect to trading bot first' : ''"
              :disabled="!(!tradeEndpoint && connected === false)"
            >
              <UButton
                type="button"
                color="primary"
                :loading="placingTrades"
                :disabled="placingTrades || localTrades.length === 0 || (!tradeEndpoint && connected === false)"
                @click="onPlaceTradesClick"
              >
                <template #leading>
                  <UIcon
                    v-if="!placingTrades"
                    name="i-lucide-check-circle"
                    class="size-4"
                  />
                </template>
                {{ placingTrades ? 'Placing Trades...' : 'Place Trades' }}
              </UButton>
            </UTooltip>
          </div>
        </template>
      </div>
    </template>
  </UModal>

  <!-- Place Trades Confirmation -->
  <UModal
    v-model:open="isConfirmOpen"
    :ui="{ width: 'sm:max-w-md' }"
  >
    <template #content>
      <div class="p-5">
        <div class="flex items-center gap-3 mb-4">
          <div class="w-10 h-10 rounded-full bg-amber-100 flex items-center justify-center shrink-0">
            <UIcon
              name="i-lucide-circle-alert"
              class="size-5 text-amber-600"
            />
          </div>
          <div>
            <h3 class="text-base font-semibold text-highlighted">
              Confirm Place Trades
            </h3>
            <p class="text-xs text-muted mt-0.5">
              This action will submit orders to your broker
            </p>
          </div>
        </div>

        <p class="text-sm text-default mb-1">
          You are about to place <strong>{{ localTrades.length }} trade{{ localTrades.length !== 1 ? 's' : '' }}</strong>.
          Orders will be sent directly to Interactive Brokers and may execute immediately.
        </p>
        <p class="text-sm text-muted mb-5">
          Please review the trade list carefully before confirming.
        </p>

        <div class="flex justify-end gap-2">
          <UButton
            color="neutral"
            variant="outline"
            @click="isConfirmOpen = false"
          >
            Go Back
          </UButton>
          <UButton
            color="primary"
            @click="onConfirm"
          >
            <UIcon
              name="i-lucide-check-circle"
              class="size-4 mr-1.5"
            />
            Yes, Place Trades
          </UButton>
        </div>
      </div>
    </template>
  </UModal>

  <TradingComplianceModal
    :open="isComplianceOpen"
    @acknowledge="acknowledgeCompliance"
  />
</template>
