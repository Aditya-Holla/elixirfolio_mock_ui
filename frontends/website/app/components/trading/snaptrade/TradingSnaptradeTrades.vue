<script setup lang="ts">
const props = defineProps<{ connectionId: number, tradeVersion?: number }>()

const authStore = useAuthStore()
const userId = authStore.user?.id

const baseUrl = `/snaptrade-users/${userId}/connections/${props.connectionId}`

const { data, pending, refresh } = useResource(`${baseUrl}/orders`)

const syncing = ref(false)

const handleRefresh = async () => {
  syncing.value = true
  await usePost(`${baseUrl}/orders/sync`)
  await refresh()
  syncing.value = false
}

watch(() => props.tradeVersion, (val, oldVal) => {
  if (val !== undefined && val !== oldVal) {
    handleRefresh()
  }
})

interface Order {
  brokerage_order_id: string
  status: string
  action: string
  universal_symbol: { symbol: string, description: string } | null
  total_quantity: string
  filled_quantity: string
  execution_price: number | null
  limit_price: number | null
  order_type: string
  time_in_force: string
  time_placed: string | null
  time_executed: string | null
}

const orders = computed(() => (data.value as Order[] | null) ?? [])

const formatCurrency = (value: number | null) =>
  value != null
    ? new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', minimumFractionDigits: 2 }).format(value)
    : '—'

const formatDate = (d: string | null) => d ? new Date(d).toLocaleString() : '—'

const formatQty = (value: string | null) => {
  if (value == null) return '—'
  const num = parseFloat(value)
  return isNaN(num) ? value : new Intl.NumberFormat('en-US', { maximumFractionDigits: 8 }).format(num)
}

const actionClass = (action: string) =>
  action === 'BUY' ? 'bg-blue-100 text-blue-700 border-blue-200' : 'bg-orange-100 text-orange-700 border-orange-200'

const statusClass = (status: string) => {
  const s = status?.toUpperCase()
  if (['FILLED', 'EXECUTED'].includes(s)) return 'text-green-600'
  if (['CANCELLED', 'REJECTED', 'EXPIRED'].includes(s)) return 'text-red-500'
  return 'text-[var(--ui-text-muted)]'
}
</script>

<template>
  <div>
    <!-- Header -->
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-semibold text-[var(--ui-text-highlighted)]">
        Trades
      </h2>
      <button
        class="text-sm text-[var(--ui-primary)] hover:text-[var(--ui-primary)]/80 font-medium flex items-center gap-1.5 transition-colors"
        :disabled="pending || syncing"
        @click="handleRefresh()"
      >
        <UIcon
          :name="syncing ? 'i-lucide-loader-circle' : 'i-lucide-refresh-cw'"
          class="size-4"
          :class="{ 'animate-spin': syncing }"
        />
        Refresh
      </button>
    </div>

    <!-- Loading -->
    <div
      v-if="pending && orders.length === 0"
      class="flex flex-col items-center justify-center py-12"
    >
      <UIcon
        name="i-lucide-loader-circle"
        class="size-8 text-primary animate-spin mb-3"
      />
      <p class="text-sm text-muted">
        Loading trades...
      </p>
    </div>

    <!-- Empty -->
    <div
      v-else-if="!pending && orders.length === 0"
      class="flex flex-col items-center justify-center py-12 text-center"
    >
      <UIcon
        name="i-lucide-receipt"
        class="size-10 text-dimmed mb-3"
      />
      <p class="text-sm font-medium text-muted">
        No trades found
      </p>
    </div>

    <!-- Table -->
    <div
      v-else
      class="overflow-x-auto"
    >
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-default">
            <th class="text-left py-3 px-4 text-sm font-semibold text-highlighted">
              Symbol
            </th>
            <th class="text-left py-3 px-4 text-sm font-semibold text-highlighted">
              Action
            </th>
            <th class="text-left py-3 px-4 text-sm font-semibold text-highlighted">
              Status
            </th>
            <th class="text-right py-3 px-4 text-sm font-semibold text-highlighted">
              Qty (filled/total)
            </th>
            <th class="text-right py-3 px-4 text-sm font-semibold text-highlighted">
              Price
            </th>
            <th class="text-left py-3 px-4 text-sm font-semibold text-highlighted">
              Type
            </th>
            <th class="text-left py-3 px-4 text-sm font-semibold text-highlighted">
              Placed
            </th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="order in orders"
            :key="order.brokerage_order_id"
            class="border-b border-default last:border-0 hover:bg-accented transition-colors"
          >
            <td class="py-3 px-4">
              <p class="font-semibold text-highlighted">
                {{ order.universal_symbol?.symbol ?? '—' }}
              </p>
              <p class="text-xs text-dimmed truncate max-w-[140px]">
                {{ order.universal_symbol?.description ?? '' }}
              </p>
            </td>
            <td class="py-3 px-4">
              <span
                class="inline-flex items-center px-2 py-0.5 rounded border text-xs font-semibold"
                :class="actionClass(order.action)"
              >
                {{ order.action }}
              </span>
            </td>
            <td
              class="py-3 px-4 text-xs font-medium capitalize"
              :class="statusClass(order.status)"
            >
              {{ order.status?.toLowerCase() ?? '—' }}
            </td>
            <td class="py-3 px-4 text-right text-default">
              {{ formatQty(order.filled_quantity) }} / {{ formatQty(order.total_quantity) }}
            </td>
            <td class="py-3 px-4 text-right text-default">
              {{ formatCurrency(order.execution_price ?? order.limit_price) }}
            </td>
            <td class="py-3 px-4 text-muted">
              {{ order.order_type }} · {{ order.time_in_force }}
            </td>
            <td class="py-3 px-4 text-xs text-dimmed">
              {{ formatDate(order.time_placed) }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
