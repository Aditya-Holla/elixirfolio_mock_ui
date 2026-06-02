<script setup lang="ts">
const props = defineProps<{ connectionId: number }>()
const emit = defineEmits<{ 'allocations-changed': [], 'trades-placed': [] }>()

const authStore = useAuthStore()
const userId = authStore.user?.id
const toast = useToast()

// ── Types ─────────────────────────────────────────────────────────────────────

interface StrategyAllocation {
  id: number
  player_id: number
  player_type: string
  name: string
  targetAllocation: number
  allocations: SymbolAllocationItem[]
}

interface SymbolAllocationItem {
  entity_type: string
  entity_id: number
  entity_name: string
  name: string
  symbol: string
  allocation: number
}

interface PlayerSubscription {
  id: number
  player_id: number
  player_name: string
  player_type: string
  configuration: any
  allocations: any
}

// ── Allocations ───────────────────────────────────────────────────────────────

const allocationsData = ref<StrategyAllocation[]>([])
const loadingAllocations = ref(false)

const baseUrl = `/snaptrade-users/${userId}/connections/${props.connectionId}`

const fetchAllocations = async () => {
  loadingAllocations.value = true
  try {
    const { data, error } = await useGet(`${baseUrl}/allocations`)
    if (error || !data?.data) return

    const items: object[] = data.data
    allocationsData.value = items.map((item: object) => ({
      id: item.id,
      player_id: item.player_id,
      player_type: item.player_type,
      name: item.name,
      targetAllocation: Number(item.target_allocation),
      allocations: [],
    }))

    if (items.length === 0) return

    const { data: allocData, error: allocError } = await usePost('/subscriptions/allocations', {
      players: items.map((item: object) => ({ player_id: item.player_id, player_type: item.player_type })),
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
      allocationsData.value = allocationsData.value.map(alloc => ({
        ...alloc,
        allocations: grouped[`${alloc.player_id}_${alloc.player_type}`] ?? [],
      }))
    }
  }
  catch (err) {
    console.error('Failed to fetch allocations:', err)
  }
  finally {
    loadingAllocations.value = false
  }
}

// ── Players ───────────────────────────────────────────────────────────────────

const availablePlayers = ref<PlayerSubscription[]>([])
const loadingPlayers = ref(false)
const selectedPlayerFilter = ref('all')

const playerFilterOptions = computed(() => {
  const types = [...new Set(availablePlayers.value.map(p => p.player_type))]
  return [
    { label: 'All', value: 'all' },
    ...types.map(type => ({ label: type, value: type })),
  ]
})

const filteredPlayers = computed(() => {
  if (selectedPlayerFilter.value === 'all') return availablePlayers.value
  return availablePlayers.value.filter(p => p.player_type === selectedPlayerFilter.value)
})

const getPlayerTypeColor = (type: string) => {
  const colors: Record<string, string> = {
    'signal-account': 'bg-emerald-100 text-emerald-700 border-emerald-200',
    'portfolio': 'bg-blue-100 text-blue-700 border-blue-200',
    'darwin-portfolio': 'bg-purple-100 text-purple-700 border-purple-200',
  }
  return colors[type] || 'bg-gray-100 text-gray-700 border-gray-200'
}

const getExistingAllocation = (player: PlayerSubscription) =>
  allocationsData.value.find(a => a.player_id === player.player_id && a.player_type === player.player_type)

const fetchSubscriptionDetails = async () => {
  loadingPlayers.value = true
  try {
    const { data, error } = await useGet(`/users/${userId}/subscription-details`)
    if (!error && data?.data) {
      availablePlayers.value = (data.data as PlayerSubscription[]).filter(p => p.player_type !== 'group')
    }
  }
  catch (err) {
    console.error('Failed to fetch subscription details:', err)
  }
  finally {
    loadingPlayers.value = false
  }
}

// ── Add / Edit modal ──────────────────────────────────────────────────────────

const isAddAllocationModalOpen = ref(false)
const isAllocationInputModalOpen = ref(false)
const isEditMode = ref(false)
const selectedPlayer = ref<PlayerSubscription | null>(null)
const editingAllocation = ref<StrategyAllocation | null>(null)
const allocationPercentage = ref<number | null>(null)
const savingAllocation = ref(false)

const isValidAllocation = computed(() => {
  const v = allocationPercentage.value
  return v !== null && v > 0 && v <= 100
})

const onAllocationInput = (event: Event) => {
  const target = event.target as HTMLInputElement
  let value = Number(target.value)
  if (value < 0) value = 0
  if (value > 100) value = 100
  allocationPercentage.value = value
}

const openAddAllocationModal = async () => {
  selectedPlayerFilter.value = 'all'
  isAddAllocationModalOpen.value = true
  await fetchSubscriptionDetails()
}

const openAllocationInput = (player: PlayerSubscription) => {
  selectedPlayer.value = player
  const existing = getExistingAllocation(player)
  allocationPercentage.value = existing ? existing.targetAllocation : 0
  isEditMode.value = false
  editingAllocation.value = null
  isAllocationInputModalOpen.value = true
}

const openEditAllocation = (allocation: StrategyAllocation) => {
  isEditMode.value = true
  editingAllocation.value = allocation
  allocationPercentage.value = allocation.targetAllocation
  isAllocationInputModalOpen.value = true
}

const saveAllocation = async () => {
  if (!isValidAllocation.value) return

  savingAllocation.value = true
  const playerId = isEditMode.value ? editingAllocation.value?.player_id : selectedPlayer.value?.player_id
  const playerType = isEditMode.value ? editingAllocation.value?.player_type : selectedPlayer.value?.player_type

  if (!playerId || !playerType) {
    savingAllocation.value = false
    return
  }

  try {
    const { error } = await usePost(`${baseUrl}/allocations`, {
      player_id: playerId,
      player_type: playerType,
      target_allocation: allocationPercentage.value,
    })

    if (error) {
      toast.add({ title: 'Error', description: 'Failed to save allocation.', color: 'error' })
      return
    }

    toast.add({
      title: isEditMode.value ? 'Allocation Updated' : 'Allocation Added',
      description: isEditMode.value ? 'Strategy allocation has been updated.' : 'Strategy allocation has been added.',
      color: 'success',
    })
    await fetchAllocations()
    emit('allocations-changed')
  }
  catch {
    toast.add({ title: 'Error', description: 'Failed to save allocation.', color: 'error' })
  }
  finally {
    savingAllocation.value = false
    isAllocationInputModalOpen.value = false
    isAddAllocationModalOpen.value = false
    selectedPlayer.value = null
    allocationPercentage.value = 0
    isEditMode.value = false
    editingAllocation.value = null
  }
}

// ── Delete ────────────────────────────────────────────────────────────────────

const isDeleteConfirmModalOpen = ref(false)
const allocationToDelete = ref<StrategyAllocation | null>(null)

const openDeleteConfirm = (allocation: StrategyAllocation) => {
  allocationToDelete.value = allocation
  isDeleteConfirmModalOpen.value = true
}

const confirmDelete = async () => {
  if (!allocationToDelete.value) return

  try {
    const { error } = await useDelete(`${baseUrl}/allocations/${allocationToDelete.value.id}`)

    if (!error) {
      allocationsData.value = allocationsData.value.filter(a => a.id !== allocationToDelete.value!.id)
      toast.add({ title: 'Allocation Removed', description: 'Strategy allocation has been removed.', color: 'info' })
      emit('allocations-changed')
    }
    else {
      toast.add({ title: 'Error', description: 'Failed to delete allocation.', color: 'error' })
    }
  }
  catch {
    toast.add({ title: 'Error', description: 'Failed to delete allocation.', color: 'error' })
  }
  finally {
    isDeleteConfirmModalOpen.value = false
    allocationToDelete.value = null
  }
}

// ── Reallocate ────────────────────────────────────────────────────────────────

const generatingTrades = ref(false)
const isTradesModalOpen = ref(false)
const tradesData = ref<any[]>([])
const netLiquidation = ref(0)
const { calculateTrades } = useTradeCalculator()

const generateTrades = async () => {
  generatingTrades.value = true
  try {
    const { data: balData } = await useGet(`${baseUrl}/account-details`)
    const fetchedNetLiquidation = Number((balData as any)?.data?.net_liquidation ?? 0)

    if (fetchedNetLiquidation <= 0) {
      toast.add({ title: 'Error', description: 'Net liquidation value is not available.', color: 'error' })
      return
    }

    netLiquidation.value = fetchedNetLiquidation

    const { data: posData } = await useGet(`${baseUrl}/positions`)
    const rawPositions = ((posData as any)?.data as any[]) ?? []

    const mappedPositions = rawPositions.map((pos: any, i: number) => {
      const symbol = pos.symbol?.symbol?.symbol ?? 'N/A'
      const units = (pos.units ?? 0) + (pos.fractional_units ?? 0)
      const price = pos.price ?? 0
      return {
        id: `snaptrade-${i}`,
        symbol,
        position: units,
        marketPrice: price,
        marketValue: units * price,
        averageCost: pos.average_purchase_price ?? 0,
        unrealizedPNL: pos.open_pnl ?? 0,
        realizedPNL: 0,
        account: 'snaptrade',
      }
    })

    const priceMap: Record<string, number> = {}
    for (const pos of mappedPositions) {
      if (pos.symbol !== 'N/A') priceMap[pos.symbol] = pos.marketPrice || pos.averageCost
    }

    const allocationSymbols = new Set<string>()
    for (const strategy of allocationsData.value) {
      for (const item of strategy.allocations) {
        if (item.symbol) allocationSymbols.add(item.symbol)
      }
    }

    const missingSymbols = [...allocationSymbols].filter(s => !priceMap[s])
    if (missingSymbols.length > 0) {
      try {
        const { data, error } = await usePost('/tickers/fields', { symbols: missingSymbols })
        if (!error && (data as any)?.data) {
          for (const ticker of (data as any).data) {
            if (ticker.symbol && ticker.price?.latest) {
              priceMap[ticker.symbol] = parseFloat(ticker.price.latest)
            }
          }
        }
      }
      catch { /* prices best-effort */ }
    }

    const trades = calculateTrades(mappedPositions, allocationsData.value, fetchedNetLiquidation, priceMap)

    if (trades.length === 0) {
      toast.add({ title: 'No Trades Needed', description: 'Current positions already match your target allocations.', color: 'info' })
      return
    }

    tradesData.value = trades
    isTradesModalOpen.value = true
    toast.add({ title: 'Trades Generated', description: `${trades.length} trade(s) have been generated successfully`, color: 'success' })
  }
  catch (err) {
    console.error('Failed to generate trades:', err)
    toast.add({ title: 'Error', description: 'Failed to generate trades. Please try again.', color: 'error' })
  }
  finally {
    generatingTrades.value = false
  }
}

const handleTradesPlaced = () => {
  tradesData.value = []
  isTradesModalOpen.value = false
  emit('trades-placed')
}

onMounted(fetchAllocations)
</script>

<template>
  <div>
    <!-- Header -->
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-semibold text-highlighted">
        Allocations
      </h2>
      <div class="flex items-center gap-3">
        <button
          v-if="!loadingAllocations"
          class="text-sm text-primary hover:text-(--ui-primary)/80 font-medium flex items-center gap-1.5 transition-colors"
          @click="fetchAllocations"
        >
          <UIcon
            name="i-lucide-refresh-cw"
            class="size-4"
          />
          Refresh
        </button>
        <UIcon
          v-else
          name="i-lucide-loader-circle"
          class="size-4 text-primary animate-spin"
        />

        <UButton
          color="primary"
          size="sm"
          :disabled="generatingTrades || allocationsData.length === 0"
          @click="generateTrades"
        >
          <UIcon
            v-if="generatingTrades"
            name="i-lucide-loader-circle"
            class="size-4 mr-1.5 animate-spin"
          />
          <UIcon
            v-else
            name="i-lucide-shuffle"
            class="size-4 mr-1.5"
          />
          {{ generatingTrades ? 'Reallocating...' : 'Reallocate' }}
        </UButton>
      </div>
    </div>

    <SubscriptionAllocationsList
      :allocations="allocationsData"
      :loading="loadingAllocations"
      @edit="openEditAllocation"
      @delete="openDeleteConfirm"
    />

    <div class="flex justify-center mt-4">
      <button
        class="flex items-center gap-1.5 text-sm font-medium text-primary hover:text-(--ui-primary)/80 transition-colors"
        @click="openAddAllocationModal"
      >
        <UIcon
          name="i-lucide-plus"
          class="size-4"
        />
        Add
      </button>
    </div>

    <!-- Add Allocation Modal — Player Selection -->
    <UModal v-model:open="isAddAllocationModalOpen">
      <template #content>
        <div class="p-6 min-w-[500px]">
          <h3 class="text-lg font-semibold text-highlighted mb-4">
            Select Player
          </h3>

          <div class="mb-4">
            <label class="block text-sm font-medium text-highlighted mb-2">
              Player Type
            </label>
            <USelect
              v-model="selectedPlayerFilter"
              :items="playerFilterOptions"
              value-key="value"
              class="w-48"
            />
          </div>

          <div
            v-if="loadingPlayers"
            class="flex justify-center py-12"
          >
            <UIcon
              name="i-lucide-loader-circle"
              class="size-8 text-primary animate-spin"
            />
          </div>

          <div
            v-else
            class="space-y-2 max-h-[400px] overflow-y-auto"
          >
            <div
              v-for="player in filteredPlayers"
              :key="player.id"
              class="flex items-center justify-between p-3 bg-default border border-default rounded-lg hover:border-accented hover:bg-accented transition-all cursor-pointer"
              @click="openAllocationInput(player)"
            >
              <span class="font-medium text-highlighted">{{ player.player_name }}</span>
              <div class="flex items-center gap-2">
                <span
                  v-if="getExistingAllocation(player)"
                  class="text-sm font-semibold text-primary"
                >
                  {{ getExistingAllocation(player)?.targetAllocation }}%
                </span>
                <span
                  class="px-2 py-0.5 text-xs font-medium rounded border"
                  :class="getPlayerTypeColor(player.player_type)"
                >
                  {{ player.player_type }}
                </span>
              </div>
            </div>

            <div
              v-if="filteredPlayers.length === 0"
              class="p-8 text-center"
            >
              <UIcon
                name="i-lucide-search-x"
                class="size-10 text-dimmed mx-auto mb-2"
              />
              <p class="text-muted">
                No players found
              </p>
            </div>
          </div>

          <div class="flex justify-end mt-6 pt-4 border-t border-default">
            <UButton
              color="neutral"
              variant="outline"
              @click="isAddAllocationModalOpen = false"
            >
              Cancel
            </UButton>
          </div>
        </div>
      </template>
    </UModal>

    <!-- Allocation Percentage Input Modal -->
    <UModal v-model:open="isAllocationInputModalOpen">
      <template #content>
        <div class="p-5 w-[320px]">
          <h3 class="text-base font-semibold text-highlighted mb-4">
            Allocation Percentage
          </h3>

          <div class="mb-4">
            <p class="text-sm text-muted mb-3">
              {{ isEditMode ? editingAllocation?.name : selectedPlayer?.player_name }}
            </p>
            <div class="relative">
              <input
                v-model.number="allocationPercentage"
                type="number"
                min="0"
                max="100"
                step="1"
                placeholder="Enter percentage"
                class="w-full px-3 py-2 pr-8 text-sm bg-default border border-default rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent text-highlighted placeholder:text-dimmed"
                @input="onAllocationInput"
              >
              <span class="absolute right-3 top-1/2 -translate-y-1/2 text-muted font-medium text-sm">%</span>
            </div>
          </div>

          <div class="flex justify-end gap-2">
            <UButton
              color="neutral"
              variant="outline"
              size="sm"
              @click="isAllocationInputModalOpen = false"
            >
              Cancel
            </UButton>
            <UButton
              color="primary"
              size="sm"
              :disabled="!isValidAllocation || savingAllocation"
              :loading="savingAllocation"
              @click="saveAllocation"
            >
              {{ isEditMode ? 'Save' : 'Add' }}
            </UButton>
          </div>
        </div>
      </template>
    </UModal>

    <!-- Generated Trades Modal -->
    <GeneratedTradesModal
      v-model:open="isTradesModalOpen"
      :trades="tradesData"
      :user-id="userId ?? null"
      :connection-id="connectionId"
      :account-id="null"
      :net-liquidation="netLiquidation"
      :loading="generatingTrades"
      :trade-endpoint="`${baseUrl}/place-trades`"
      @success="handleTradesPlaced"
    />

    <!-- Delete Confirmation Modal -->
    <UModal v-model:open="isDeleteConfirmModalOpen">
      <template #content>
        <div class="p-5 w-[350px]">
          <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center">
              <UIcon
                name="i-lucide-trash-2"
                class="size-5 text-red-600"
              />
            </div>
            <h3 class="text-base font-semibold text-highlighted">
              Delete Allocation
            </h3>
          </div>

          <p class="text-sm text-muted mb-2">
            Are you sure you want to delete this allocation?
          </p>
          <p
            v-if="allocationToDelete"
            class="text-sm font-medium text-highlighted mb-4"
          >
            {{ allocationToDelete.name }}
          </p>

          <div class="flex justify-end gap-2">
            <UButton
              color="neutral"
              variant="outline"
              size="sm"
              @click="isDeleteConfirmModalOpen = false"
            >
              Cancel
            </UButton>
            <UButton
              color="error"
              size="sm"
              @click="confirmDelete"
            >
              Delete
            </UButton>
          </div>
        </div>
      </template>
    </UModal>
  </div>
</template>
