<script setup lang="ts">
const props = defineProps<{ connectionId: number, allocationVersion?: number }>()

const authStore = useAuthStore()
const userId = authStore.user?.id

const baseUrl = `/snaptrade-users/${userId}/connections/${props.connectionId}`

const { data, pending, refresh } = useResource(`${baseUrl}/positions`)

const syncing = ref(false)

const handleRefresh = async () => {
  syncing.value = true
  await usePost(`${baseUrl}/positions/sync`)
  await refresh()
  syncing.value = false
}

interface Position {
  symbol: {
    symbol: {
      symbol: string
      description: string
      currency: { code: string }
      exchange: { code: string }
    }
  }
  units: number
  fractional_units: number
  price: number
  open_pnl: number
  average_purchase_price: number
  currency: { code: string }
}

interface SymbolAllocationItem {
  entity_type: string
  entity_id: number
  entity_name: string
  name: string
  symbol: string
  allocation: number
}

interface StrategyAllocation {
  id: number
  player_id: number
  player_type: string
  name: string
  targetAllocation: number
  allocations: SymbolAllocationItem[]
}

const positions = computed(() => (data.value as Position[] | null) ?? [])

// Fetch balances for net liquidation
const { data: balancesData } = useResource(`${baseUrl}/account-details`)

interface BalanceResult {
  net_liquidation: number
}

const netLiquidation = computed(() => (balancesData.value as BalanceResult | null)?.net_liquidation ?? 0)

// Fetch allocations for current/target allocation columns
const allocationsData = ref<StrategyAllocation[]>([])

const fetchAllocations = async () => {
  const baseUrl = `/snaptrade-users/${userId}/connections/${props.connectionId}`
  const { data: snapData, error } = await useGet(`${baseUrl}/allocations`)
  if (error || !snapData?.data) return

  const items = snapData.data
  const allocs: StrategyAllocation[] = items.map((item: any) => ({
    id: item.id,
    player_id: item.player_id,
    player_type: item.player_type,
    name: item.name,
    targetAllocation: Number(item.target_allocation),
    allocations: [],
  }))

  if (items.length === 0) {
    allocationsData.value = allocs
    return
  }

  const { data: allocData, error: allocError } = await usePost('/subscriptions/allocations', {
    players: items.map((item: any) => ({ player_id: item.player_id, player_type: item.player_type })),
    report_type: 'level-1',
    format: 'json',
  })

  if (!allocError && allocData?.data) {
    const grouped: Record<string, SymbolAllocationItem[]> = {}
    for (const row of allocData.data) {
      const key = `${row.entity_id}_${row.entity_type}`
      if (!grouped[key]) grouped[key] = []
      grouped[key].push(row)
    }
    allocationsData.value = allocs.map(alloc => ({
      ...alloc,
      allocations: grouped[`${alloc.player_id}_${alloc.player_type}`] ?? [],
    }))
  }
  else {
    allocationsData.value = allocs
  }
}

onMounted(fetchAllocations)

watch(() => props.allocationVersion, (val, oldVal) => {
  if (val !== undefined && val !== oldVal) {
    fetchAllocations()
  }
})

const totalUnits = (p: Position) => (p.units ?? 0)
const marketValue = (p: Position) => totalUnits(p) * (p.price ?? 0)

const getCurrentAllocation = (position: Position): number | null => {
  if (!netLiquidation.value || netLiquidation.value === 0) return null
  const units = totalUnits(position)
  const price = position.price ?? 0
  if (!price) return null
  return (units * price) / netLiquidation.value * 100
}

const getTargetAllocation = (position: Position): number | null => {
  if (!allocationsData.value.length) return null
  const sym = position.symbol?.symbol?.symbol
  if (!sym) return null

  let totalScaledAllocation = 0
  for (const allocation of allocationsData.value) {
    if (!allocation.allocations?.length) continue
    const item = allocation.allocations.find(a => a.symbol === sym)
    if (item) {
      const suggestedAllocation = Number(item.allocation) * 100
      const scaledAllocation = (allocation.targetAllocation / 100) * suggestedAllocation
      totalScaledAllocation += scaledAllocation
    }
  }
  if (totalScaledAllocation === 0) return null
  return Number(totalScaledAllocation.toFixed(2))
}

const formatCurrency = (value: number, code = 'USD') =>
  new Intl.NumberFormat('en-US', { style: 'currency', currency: code, minimumFractionDigits: 2 }).format(value)

const formatPercent = (value: number) => `${value.toFixed(2)}%`
</script>

<template>
  <div>
    <!-- Header -->
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-semibold text-highlighted">
        Positions
      </h2>
      <button
        class="text-sm text-primary hover:text-(--ui-primary)/80 font-medium flex items-center gap-1.5 transition-colors"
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
      v-if="pending && positions.length === 0"
      class="flex flex-col items-center justify-center py-12"
    >
      <UIcon
        name="i-lucide-loader-circle"
        class="size-8 text-primary animate-spin mb-3"
      />
      <p class="text-sm text-muted">
        Loading positions...
      </p>
    </div>

    <!-- Empty -->
    <div
      v-else-if="!pending && positions.length === 0"
      class="flex flex-col items-center justify-center py-12 text-center"
    >
      <UIcon
        name="i-lucide-bar-chart-2"
        class="size-10 text-dimmed mb-3"
      />
      <p class="text-sm font-medium text-muted">
        No positions found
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
            <th class="text-right py-3 px-4 text-sm font-semibold text-highlighted">
              Current Quantity
            </th>
            <th class="text-right py-3 px-4 text-sm font-semibold text-highlighted">
              Current Price
            </th>
            <th class="text-right py-3 px-4 text-sm font-semibold text-highlighted">
              Market Value
            </th>
            <th class="text-right py-3 px-4 text-sm font-semibold text-highlighted">
              Current Allocation
            </th>
            <th class="text-right py-3 px-4 text-sm font-semibold text-highlighted">
              Target Allocation
            </th>
            <th class="text-right py-3 px-4 text-sm font-semibold text-highlighted">
              Avg Cost
            </th>
            <th class="text-right py-3 px-4 text-sm font-semibold text-highlighted">
              P&L
            </th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="(position, i) in positions"
            :key="i"
            class="border-b border-default last:border-0 hover:bg-accented transition-colors"
          >
            <td class="py-3 px-4">
              <p class="font-semibold text-highlighted">
                {{ position.symbol?.symbol?.symbol ?? '—' }}
              </p>
              <p class="text-xs text-dimmed">
                {{ position.symbol?.symbol?.exchange?.code ?? '' }}
              </p>
            </td>
            <td class="py-3 px-4 text-right font-medium">
              {{ totalUnits(position) }}
            </td>
            <td class="py-3 px-4 text-right text-default">
              {{ formatCurrency(position.price, position.currency?.code) }}
            </td>
            <td class="py-3 px-4 text-right font-medium text-highlighted">
              {{ formatCurrency(marketValue(position), position.currency?.code) }}
            </td>
            <td class="py-3 px-4 text-right font-medium">
              <span v-if="getCurrentAllocation(position) !== null">
                {{ formatPercent(getCurrentAllocation(position)!) }}
              </span>
              <span
                v-else
                class="text-dimmed"
              >—</span>
            </td>
            <td class="py-3 px-4 text-right font-medium">
              <span
                v-if="getTargetAllocation(position) !== null"
                class="text-primary"
              >
                {{ formatPercent(getTargetAllocation(position)!) }}
              </span>
              <span
                v-else
                class="text-dimmed"
              >—</span>
            </td>
            <td class="py-3 px-4 text-right text-default">
              {{ formatCurrency(position.average_purchase_price, position.currency?.code) }}
            </td>
            <td
              class="py-3 px-4 text-right font-medium"
              :class="(position.open_pnl ?? 0) >= 0 ? 'text-green-600' : 'text-red-500'"
            >
              {{ formatCurrency(position.open_pnl ?? 0, position.currency?.code) }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
