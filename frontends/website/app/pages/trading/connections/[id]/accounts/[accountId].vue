<script setup lang="ts">
definePageMeta({ middleware: ['trading-access'] })

const route = useRoute()
const router = useRouter()
const toast = useToast()
const { $echo } = useNuxtApp()
const { connectionStatus, stoppingContainer, setup: setupConnectionStatus, stopContainer, teardown: teardownConnectionStatus } = useIBConnectionStatus(Number(route.params.id))

const connectionId = computed(() => Number(route.params.id))
const accountId = computed(() => Number(route.params.accountId))

interface IbUserAccount {
  id: number
  name: string
  account_id: string
  net_liquidation: number
  cash: number
  positions: object[] | null
  details_reported_at: string | null
  ib_user_connection_id: number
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

interface PlayerSubscription {
  id: number
  player_id: number
  player_name: string
  player_type: string
  configuration: unknown
  allocations: unknown
}

const userId = ref<number | null>(null)
const account = ref<IbUserAccount | null>(null)
const connectionName = ref('')
const loadingAccount = ref(false)
const tickerPrices = ref<Record<string, number>>({})

// Allocations state
const allocationsData = ref<StrategyAllocation[]>([])
const loadingAllocations = ref(false)

// Refresh trigger state
const refreshingAccountDetails = ref(false)
const refreshingPositions = ref(false)
const loadingTrades = ref(false)
const lastTradesUpdate = ref<Date | null>(null)
const tradesHistoryData = ref<object[]>([])

// Logs state
interface GatewayLogEntry { level: 'INFO' | 'WARNING' | 'ERROR', message: string, time: string }
const gatewayLogs = ref<GatewayLogEntry[]>([])
const loadingLogs = ref(false)
const logsCopied = ref(false)
const logsContainerRef = ref<HTMLElement | null>(null)

// Trades state
const generatingTrades = ref(false)
const isTradesModalOpen = ref(false)
const tradesData = ref<object[]>([])

const { calculateTrades } = useTradeCalculator()

// Add/edit allocation modal state
const isAddAllocationModalOpen = ref(false)
const isAllocationInputModalOpen = ref(false)
const isDeleteConfirmModalOpen = ref(false)
const isDisconnectConfirmOpen = ref(false)
const availablePlayers = ref<PlayerSubscription[]>([])
const loadingPlayers = ref(false)
const selectedPlayer = ref<PlayerSubscription | null>(null)
const allocationPercentage = ref<number | null>(null)
const isEditMode = ref(false)
const editingAllocation = ref<StrategyAllocation | null>(null)
const allocationToDelete = ref<StrategyAllocation | null>(null)
const savingAllocation = ref(false)
const selectedPlayerFilter = ref('all')

// Tabs
const tabItems = computed(() => [
  { id: 'allocations', label: 'Allocations', slot: 'allocations', isPermanent: true },
  { id: 'positions', label: 'Positions', slot: 'positions', isPermanent: true },
  { id: 'trades-history', label: 'Trades', slot: 'trades-history', isPermanent: true },
  { id: 'logs', label: 'Logs', slot: 'logs', isPermanent: true },
])
const { currentTab, tabs } = useTabs(tabItems)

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

const getExistingAllocation = (player: PlayerSubscription): StrategyAllocation | undefined => {
  return allocationsData.value.find(
    a => a.player_id === player.player_id && a.player_type === player.player_type,
  )
}

const formatCurrency = (value: number | null) => {
  if (value === null || value === undefined) return '—'
  return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', minimumFractionDigits: 2 }).format(value)
}

const formatDate = (dateStr: string | null) => {
  if (!dateStr) return 'Never'
  return new Date(dateStr).toLocaleString()
}

// Load account from connection
const fetchAccount = async () => {
  if (!userId.value) return

  loadingAccount.value = true
  try {
    const { data, error } = await useGet(`/ib-users/${userId.value}/connections/${connectionId.value}`)

    if (!error && data?.data) {
      const conn = data.data
      connectionName.value = conn.name
      account.value = conn.accounts?.find((a: IbUserAccount) => a.id === accountId.value) ?? null

      if (!account.value) {
        toast.add({ title: 'Not found', description: 'Account not found.', color: 'error' })
        router.push(`/trading/connections/${connectionId.value}`)
      }
    }
    else {
      toast.add({ title: 'Error', description: 'Failed to load account.', color: 'error' })
      router.push(`/trading/connections/${connectionId.value}`)
    }
  }
  catch (err) {
    console.error('Failed to fetch account:', err)
    router.push(`/trading/connections/${connectionId.value}`)
  }
  finally {
    loadingAccount.value = false
  }
}

const isAdmin = ref(false)
const isLoginModalOpen = ref(false)
const isConnectionProgressOpen = ref(false)
const connectionProgressFormData = ref<{ name: string, ib_username: string, ib_password: string, is_live: boolean } | null>(null)

const getAuthUser = async () => {
  try {
    const { data, error } = await useGet('/me')
    if (!error && data?.data) {
      const u = data.data
      userId.value = u.id
      isAdmin.value = Array.isArray(u.roles) && u.roles.includes('admin')
    }
  }
  catch (err) {
    console.error('Error fetching user:', err)
  }
}

const handleFormSubmit = (data: { name: string, ib_username: string, ib_password: string, is_live: boolean }) => {
  isLoginModalOpen.value = false
  connectionProgressFormData.value = data
  isConnectionProgressOpen.value = true
}

const handleConnectionSuccess = () => {
  fetchAccount()
}

// ── Allocations ───────────────────────────────────────────────────────────────

const fetchSubscriptionAllocations = async () => {
  if (!accountId.value) return

  loadingAllocations.value = true
  try {
    const { data, error } = await useGet(`/ib-user-accounts/${accountId.value}/subscription-allocations`)

    if (error || !data?.data) return

    const items = data.data
    allocationsData.value = items.map(item => ({
      id: item.id,
      player_id: item.player_id,
      player_type: item.player_type,
      name: item.name,
      targetAllocation: Number(item.target_allocation),
      allocations: [],
    }))

    if (items.length === 0) return

    const players = items.map(item => ({
      player_id: item.player_id,
      player_type: item.player_type,
    }))

    const { data: allocData, error: allocError } = await usePost('/subscriptions/allocations', {
      players,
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

const fetchSubscriptionDetails = async () => {
  loadingPlayers.value = true
  try {
    const { data, error } = await useGet(`/users/${userId.value}/subscription-details`)

    if (!error && data?.data) {
      availablePlayers.value = data.data.filter(
        (player: PlayerSubscription) => player.player_type !== 'group',
      )
    }
  }
  catch (err) {
    console.error('Failed to fetch subscription details:', err)
  }
  finally {
    loadingPlayers.value = false
  }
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
  if (!isValidAllocation.value || !accountId.value) return

  savingAllocation.value = true

  const playerId = isEditMode.value ? editingAllocation.value?.player_id : selectedPlayer.value?.player_id
  const playerType = isEditMode.value ? editingAllocation.value?.player_type : selectedPlayer.value?.player_type

  if (!playerId || !playerType) {
    savingAllocation.value = false
    return
  }

  try {
    const { error } = await usePost(`/ib-user-accounts/${accountId.value}/subscription-allocations`, {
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

    await fetchSubscriptionAllocations()
  }
  catch (err) {
    console.error('Failed to save allocation:', err)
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

const openDeleteConfirm = (allocation: StrategyAllocation) => {
  allocationToDelete.value = allocation
  isDeleteConfirmModalOpen.value = true
}

const confirmDelete = async () => {
  if (!allocationToDelete.value || !accountId.value) return

  try {
    const { error } = await usePost(
      `/ib-user-accounts/${accountId.value}/subscription-allocations/${allocationToDelete.value.id}`,
      { _method: 'DELETE' },
    )

    if (!error) {
      allocationsData.value = allocationsData.value.filter(a => a.id !== allocationToDelete.value!.id)
      toast.add({ title: 'Allocation Removed', description: 'Strategy allocation has been removed.', color: 'info' })
    }
    else {
      toast.add({ title: 'Error', description: 'Failed to delete allocation.', color: 'error' })
    }
  }
  catch (err) {
    console.error('Failed to delete allocation:', err)
    toast.add({ title: 'Error', description: 'Failed to delete allocation.', color: 'error' })
  }
  finally {
    isDeleteConfirmModalOpen.value = false
    allocationToDelete.value = null
  }
}

const fetchTickerPrices = async (symbols: string[]) => {
  if (!symbols.length) return

  try {
    const { data, error } = await usePost('/tickers/fields', { symbols })

    if (!error && data?.data) {
      const priceMap: Record<string, number> = {}
      for (const ticker of data.data) {
        if (ticker.symbol && ticker.price?.latest) {
          priceMap[ticker.symbol] = parseFloat(ticker.price.latest)
        }
      }
      tickerPrices.value = priceMap
    }
  }
  catch (err) {
    console.error('Failed to fetch ticker prices:', err)
  }
}

const mappedPositions = computed(() => {
  if (!account.value?.positions) return []
  return account.value.positions.map((pos: object, index: number) => {
    const symbol = pos.contract?.symbol || 'N/A'
    const marketPrice = tickerPrices.value[symbol] || 0
    const quantity = pos.quantity || 0
    return {
      id: `${pos.account_id}-${symbol}-${index}`,
      symbol,
      position: quantity,
      marketPrice,
      marketValue: marketPrice ? quantity * marketPrice : 0,
      averageCost: pos.average_cost || 0,
      unrealizedPNL: 0,
      realizedPNL: 0,
      account: pos.account_id || 'N/A',
    }
  })
})

const refreshAccountDetails = async () => {
  if (!userId.value) return
  refreshingAccountDetails.value = true
  try {
    await useGet(`/ib-users/${userId.value}/connections/${connectionId.value}/accounts/${accountId.value}/account-details`)
  }
  catch (err) {
    console.error('Failed to trigger account details refresh:', err)
  }
  finally {
    refreshingAccountDetails.value = false
  }
}

const refreshPositions = async () => {
  if (!userId.value) return
  refreshingPositions.value = true
  try {
    await useGet(`/ib-users/${userId.value}/connections/${connectionId.value}/accounts/${accountId.value}/positions`)
  }
  catch (err) {
    console.error('Failed to trigger positions refresh:', err)
  }
  finally {
    refreshingPositions.value = false
  }
}

const refreshTrades = async () => {
  if (!userId.value) return
  loadingTrades.value = true
  try {
    await useGet(`/ib-users/${userId.value}/connections/${connectionId.value}/accounts/${accountId.value}/trades`)
  }
  catch (err) {
    console.error('Failed to trigger trades refresh:', err)
    loadingTrades.value = false
  }
}

const refreshLogs = async () => {
  if (!userId.value) return
  loadingLogs.value = true
  try {
    await useGet(`/ib-users/${userId.value}/connections/${connectionId.value}/ib-logs`)
  }
  catch (err) {
    console.error('Failed to trigger logs refresh:', err)
    loadingLogs.value = false
  }
}

const copyGatewayLogs = () => {
  const text = gatewayLogs.value.map(e => `${e.time} ${e.level.padEnd(7)} ${e.message}`).join('\n')
  navigator.clipboard.writeText(text)
  logsCopied.value = true
  setTimeout(() => {
    logsCopied.value = false
  }, 2000)
}

const saveGatewayLogs = () => {
  const text = gatewayLogs.value.map(e => `${e.time} ${e.level.padEnd(7)} ${e.message}`).join('\n')
  const blob = new Blob([text], { type: 'text/plain' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = `ib-gateway-logs-${new Date().toISOString().slice(0, 19).replace(/:/g, '-')}.txt`
  a.click()
  URL.revokeObjectURL(url)
}

const generateTrades = async () => {
  if (!account.value) return

  generatingTrades.value = true
  try {
    const netLiquidation = parseFloat(String(account.value.net_liquidation)) || 0
    if (netLiquidation <= 0) {
      toast.add({ title: 'Error', description: 'Net liquidation value is not available.', color: 'error' })
      return
    }

    const priceMap: Record<string, number> = {}
    for (const pos of mappedPositions.value) {
      if (pos.symbol && pos.symbol !== 'N/A') {
        priceMap[pos.symbol] = pos.marketPrice || pos.averageCost
      }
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
        if (!error && data?.data) {
          for (const ticker of data.data) {
            if (ticker.symbol && ticker.price?.latest) {
              priceMap[ticker.symbol] = parseFloat(ticker.price.latest)
            }
          }
        }
      }
      catch (err) {
        console.error('Failed to fetch missing ticker prices:', err)
      }
    }

    const trades = calculateTrades(mappedPositions.value, allocationsData.value, netLiquidation, priceMap)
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
}

const setupDataListeners = () => {
  if (!userId.value || !connectionId.value || !$echo) return
  $echo.private(`ib-connection.${userId.value}.${connectionId.value}`)
    .listen('.account-details-data', () => fetchAccount())
    .listen('.positions-data', () => fetchAccount())
    .listen('.trades-data', (data: object) => {
      lastTradesUpdate.value = new Date()

      let rawTrades = []
      if (data.data?.trades && Array.isArray(data.data.trades)) {
        rawTrades = data.data.trades
      }
      else if (data.trades && Array.isArray(data.trades)) {
        rawTrades = data.trades
      }
      else if (Array.isArray(data)) {
        rawTrades = data
      }

      tradesHistoryData.value = rawTrades.map((trade: object, index: number) => ({
        id: `${trade.order?.id || index}-${trade.contract?.symbol}-${index}`,
        symbol: trade.contract?.symbol || 'N/A',
        exchange: trade.contract?.primary_exchange || '',
        action: trade.order?.action || 'N/A',
        quantity: trade.order?.total_quantity || 0,
        status: trade.order?.status || 'N/A',
      }))

      loadingTrades.value = false
    })
    .listen('.ib-gateway-log', (event: object) => {
      const entry: GatewayLogEntry = {
        level: event.level || 'INFO',
        message: event.message || '',
        time: new Date().toLocaleTimeString('en-US', { hour12: false }),
      }
      if (gatewayLogs.value.length >= 500) gatewayLogs.value.shift()
      gatewayLogs.value.push(entry)
    })
    .listen('.gateway-logs-data', (data: object) => {
      gatewayLogs.value = Array.isArray(data.logs) ? data.logs : []
      loadingLogs.value = false
    })
}

watch(gatewayLogs, async () => {
  await nextTick()
  if (logsContainerRef.value) {
    logsContainerRef.value.scrollTop = logsContainerRef.value.scrollHeight
  }
}, { deep: true })

watch(connectionStatus, (newStatus, oldStatus) => {
  if (newStatus === 'connected' && oldStatus !== 'connected') {
    refreshAccountDetails()
    refreshPositions()
    refreshLogs()
  }
})

onMounted(async () => {
  await getAuthUser()
  await fetchAccount()
  await fetchSubscriptionAllocations()

  const symbols = (account.value?.positions ?? [])
    .map((pos: object) => pos.contract?.symbol)
    .filter((s: object) => s && s !== 'N/A')
  await fetchTickerPrices(symbols)

  if (userId.value) await setupConnectionStatus(userId.value)
  setupDataListeners()
})

onBeforeUnmount(() => {
  teardownConnectionStatus()
})
</script>

<template>
  <div class="min-h-screen bg-default relative overflow-hidden">
    <!-- Background pattern -->
    <div class="absolute inset-0 opacity-[0.03]">
      <div
        class="absolute inset-0"
        style="background-image: linear-gradient(var(--ui-primary) 1px, transparent 1px), linear-gradient(90deg, var(--ui-primary) 1px, transparent 1px); background-size: 40px 40px;"
      />
    </div>
    <div class="absolute top-20 left-1/4 w-96 h-96 bg-primary/5 rounded-full blur-3xl animate-pulse" />
    <div
      class="absolute bottom-20 right-1/4 w-80 h-80 bg-secondary/5 rounded-full blur-3xl animate-pulse"
      style="animation-delay: 1s;"
    />

    <!-- Saved data notice -->
    <div
      v-if="connectionStatus === 'disconnected'"
      class="relative z-10 container mx-auto px-4 pt-6"
    >
      <UAlert
        icon="i-lucide-database"
        title="Showing saved data"
        description="Account details below are from the last time you connected. Connect to IB to see live figures."
        color="warning"
        variant="subtle"
      />
    </div>

    <div class="relative z-10 container mx-auto px-4 py-8">
      <!-- Header breadcrumb -->
      <div class="flex items-center gap-2 mb-8">
        <button
          class="text-sm text-muted hover:text-default transition-colors"
          @click="router.push('/trading')"
        >
          Trading
        </button>
        <UIcon
          name="i-lucide-chevron-right"
          class="size-4 text-dimmed"
        />
        <button
          class="text-sm text-muted hover:text-default transition-colors"
          @click="router.push(`/trading/connections/${connectionId}`)"
        >
          {{ connectionName || 'Connection' }}
        </button>
        <UIcon
          name="i-lucide-chevron-right"
          class="size-4 text-dimmed"
        />
        <span class="text-sm font-medium text-highlighted">
          {{ account?.account_id ?? '...' }}
        </span>
      </div>

      <!-- Loading -->
      <div
        v-if="loadingAccount"
        class="flex flex-col items-center justify-center py-16"
      >
        <div class="relative mb-6">
          <div
            class="absolute inset-0 w-16 h-16 rounded-full border-2 border-primary/20 animate-ping"
            style="animation-duration: 2s;"
          />
          <div class="relative w-16 h-16 flex items-center justify-center">
            <svg
              class="w-16 h-16 animate-spin"
              style="animation-duration: 2s;"
              viewBox="0 0 100 100"
            >
              <circle
                cx="50"
                cy="50"
                r="40"
                fill="none"
                stroke="var(--ui-border)"
                stroke-width="4"
              />
              <circle
                cx="50"
                cy="50"
                r="40"
                fill="none"
                stroke="var(--ui-primary)"
                stroke-width="4"
                stroke-linecap="round"
                stroke-dasharray="80 200"
              />
            </svg>
            <div class="absolute inset-0 flex items-center justify-center">
              <UIcon
                name="i-lucide-briefcase"
                class="size-5 text-primary"
              />
            </div>
          </div>
        </div>
        <p class="text-muted">
          Loading account...
        </p>
      </div>

      <template v-else-if="account">
        <!-- Account Details Card -->
        <div class="relative group mb-8 max-w-6xl mx-auto">
          <div class="absolute -inset-0.5 bg-linear-to-r from-primary/20 to-green-500/20 rounded-2xl blur opacity-0 group-hover:opacity-100 transition-opacity duration-500" />
          <div class="relative bg-elevated border border-default rounded-xl p-6 shadow-sm">
            <div class="flex items-center justify-between mb-6">
              <div class="flex items-center gap-4">
                <div class="relative">
                  <div class="absolute inset-0 bg-green-500/20 rounded-full blur animate-pulse" />
                  <div class="relative w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                    <UIcon
                      name="i-lucide-check-circle"
                      class="size-6 text-green-600"
                    />
                  </div>
                </div>
                <div>
                  <h2 class="text-lg font-semibold text-highlighted">
                    Account Details
                  </h2>
                  <p
                    v-if="account.details_reported_at"
                    class="text-xs text-dimmed mt-0.5"
                  >
                    Last updated: {{ formatDate(account.details_reported_at) }}
                  </p>
                </div>
              </div>

              <div class="flex items-center gap-3">
                <button
                  class="px-4 py-2 text-sm font-medium text-muted hover:text-default hover:bg-accented rounded-lg transition-all duration-200 flex items-center gap-2"
                  @click="router.push(`/trading/connections/${connectionId}`)"
                >
                  <UIcon
                    name="i-lucide-arrow-left"
                    class="size-4"
                  />
                  Back to Accounts
                </button>

                <template v-if="connectionStatus === 'connected'">
                  <button
                    v-if="!refreshingAccountDetails"
                    class="text-sm text-primary hover:text-primary/80 font-medium flex items-center gap-1.5 transition-colors"
                    @click="refreshAccountDetails"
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
                </template>

                <!-- Status badge -->
                <div
                  v-if="connectionStatus === 'disconnected'"
                  class="flex items-center gap-2 px-4 py-2 bg-red-50 border border-red-200 rounded-lg"
                >
                  <span class="relative flex h-2 w-2">
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-red-500" />
                  </span>
                  <span class="text-sm font-medium text-red-700">Disconnected</span>
                </div>
                <div
                  v-else-if="connectionStatus === 'connecting'"
                  class="flex items-center gap-2 px-4 py-2 bg-yellow-50 border border-yellow-200 rounded-lg"
                >
                  <UIcon
                    name="i-lucide-loader-circle"
                    class="size-3 text-yellow-600 animate-spin"
                  />
                  <span class="text-sm font-medium text-yellow-700">Connecting...</span>
                </div>
                <div
                  v-else
                  class="flex items-center gap-2 px-4 py-2 bg-green-50 border border-green-200 rounded-lg"
                >
                  <span class="relative flex h-2 w-2">
                    <span class="absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75 animate-ping" />
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-green-500" />
                  </span>
                  <span class="text-sm font-medium text-green-700">Connected</span>
                </div>

                <!-- Disconnect button -->
                <UButton
                  v-if="connectionStatus === 'connected'"
                  color="error"
                  variant="outline"
                  :loading="stoppingContainer"
                  :disabled="stoppingContainer"
                  @click="isDisconnectConfirmOpen = true"
                >
                  <UIcon
                    v-if="!stoppingContainer"
                    name="i-lucide-power"
                    class="size-4 mr-1.5"
                  />
                  Disconnect
                </UButton>

                <!-- Connect button -->
                <UButton
                  v-else
                  color="primary"
                  class="transition-transform duration-200 hover:scale-105"
                  :disabled="connectionStatus === 'connecting'"
                  @click="isLoginModalOpen = true"
                >
                  <UIcon
                    name="i-lucide-plug"
                    class="size-4 mr-1.5"
                  />
                  Connect
                </UButton>
              </div>
            </div>

            <div class="grid grid-cols-3 gap-4">
              <div class="bg-default rounded-lg p-4 border border-default">
                <p class="text-xs text-dimmed uppercase tracking-wide mb-1">
                  Account ID
                </p>
                <p class="text-lg font-semibold text-highlighted font-mono">
                  {{ account.account_id }}
                </p>
              </div>
              <div class="bg-default rounded-lg p-4 border border-default">
                <p class="text-xs text-dimmed uppercase tracking-wide mb-1">
                  Net Liquidation
                </p>
                <p class="text-lg font-semibold text-green-600">
                  {{ formatCurrency(account.net_liquidation) }}
                </p>
              </div>
              <div class="bg-default rounded-lg p-4 border border-default">
                <p class="text-xs text-dimmed uppercase tracking-wide mb-1">
                  Available Cash
                </p>
                <p class="text-lg font-semibold text-primary">
                  {{ formatCurrency(account.cash) }}
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- Tabs Section -->
        <div class="bg-elevated border border-default rounded-xl shadow-sm overflow-hidden max-w-6xl mx-auto">
          <UTabs
            v-model="currentTab"
            :items="tabs"
            variant="link"
            :unmount-on-hide="false"
            :ui="{ list: 'border-b border-default px-4', content: 'p-0' }"
          >
            <!-- Allocations Tab -->
            <template #allocations>
              <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                  <h2 class="text-lg font-semibold text-highlighted">
                    Allocations
                  </h2>
                  <div class="flex items-center gap-3">
                    <template v-if="connectionStatus === 'connected'">
                      <button
                        v-if="!loadingAllocations"
                        class="text-sm text-primary hover:text-primary/80 font-medium flex items-center gap-1.5 transition-colors"
                        @click="fetchSubscriptionAllocations"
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
                    </template>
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
                    class="flex items-center gap-1.5 text-sm font-medium text-primary hover:text-primary/80 transition-colors"
                    @click="openAddAllocationModal"
                  >
                    <UIcon
                      name="i-lucide-plus"
                      class="size-4"
                    />
                    Add
                  </button>
                </div>
              </div>
            </template>

            <!-- Positions Tab -->
            <template #positions>
              <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                  <h2 class="text-lg font-semibold text-highlighted">
                    Positions
                  </h2>
                  <div class="flex items-center gap-3">
                    <template v-if="connectionStatus === 'connected'">
                      <button
                        v-if="!refreshingPositions"
                        class="text-sm text-primary hover:text-primary/80 font-medium flex items-center gap-1.5 transition-colors"
                        @click="refreshPositions"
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
                    </template>
                  </div>
                </div>
                <PositionsList
                  :positions="mappedPositions"
                  :net-liquidation="account.net_liquidation"
                  :allocations="allocationsData"
                />
              </div>
            </template>

            <!-- Trades Tab -->
            <template #trades-history>
              <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                  <h2 class="text-lg font-semibold text-highlighted">
                    Trades
                  </h2>
                  <div class="flex items-center gap-3">
                    <div
                      v-if="lastTradesUpdate"
                      class="text-xs text-dimmed"
                    >
                      Last updated: {{ new Date(lastTradesUpdate).toLocaleTimeString() }}
                    </div>
                    <template v-if="connectionStatus === 'connected'">
                      <button
                        v-if="!loadingTrades"
                        class="text-sm text-primary hover:text-primary/80 font-medium flex items-center gap-1.5 transition-colors"
                        @click="refreshTrades"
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
                    </template>
                  </div>
                </div>

                <TradesHistoryList
                  :trades="tradesHistoryData"
                  :loading="loadingTrades"
                />
              </div>
            </template>

            <!-- Logs Tab -->
            <template #logs>
              <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                  <h2 class="text-lg font-semibold text-highlighted">
                    Trading Bot Logs
                  </h2>
                  <template v-if="connectionStatus === 'connected'">
                    <button
                      v-if="!loadingLogs"
                      class="text-sm text-primary hover:text-primary/80 font-medium flex items-center gap-1.5 transition-colors"
                      @click="refreshLogs"
                    >
                      <UIcon
                        name="i-lucide-refresh-cw"
                        class="size-4"
                      />
                      Fetch Logs
                    </button>
                    <UIcon
                      v-else
                      name="i-lucide-loader-circle"
                      class="size-4 text-primary animate-spin"
                    />
                  </template>
                </div>

                <div
                  v-if="gatewayLogs.length === 0 && !loadingLogs"
                  class="flex flex-col items-center justify-center py-16 text-muted"
                >
                  <UIcon
                    name="i-lucide-terminal"
                    class="size-10 mb-3 text-dimmed"
                  />
                  <p class="text-sm">
                    No logs yet.
                    <span v-if="connectionStatus === 'connected'">Click "Fetch Logs" to load them.</span>
                    <span v-else>Connect to IB Gateway to fetch logs.</span>
                  </p>
                </div>

                <div
                  v-else
                  class="bg-gray-950 border border-gray-800 rounded-xl overflow-hidden shadow-xl"
                >
                  <div class="flex items-center gap-2 px-4 py-3 bg-gray-900 border-b border-gray-800">
                    <span class="w-3 h-3 rounded-full bg-red-500" />
                    <span class="w-3 h-3 rounded-full bg-yellow-500" />
                    <span class="w-3 h-3 rounded-full bg-green-500" />
                    <span class="ml-3 text-xs text-gray-500 font-mono">IB Gateway — logs</span>
                    <div class="ml-auto flex items-center gap-2">
                      <button
                        class="flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs text-gray-400 hover:text-gray-200 hover:bg-gray-800 transition-colors"
                        @click="copyGatewayLogs"
                      >
                        <UIcon
                          :name="logsCopied ? 'i-lucide-check' : 'i-lucide-copy'"
                          class="size-3.5"
                        />
                        {{ logsCopied ? 'Copied' : 'Copy' }}
                      </button>
                      <button
                        class="flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs text-gray-400 hover:text-gray-200 hover:bg-gray-800 transition-colors"
                        @click="saveGatewayLogs"
                      >
                        <UIcon
                          name="i-lucide-download"
                          class="size-3.5"
                        />
                        Save
                      </button>
                    </div>
                  </div>
                  <div
                    ref="logsContainerRef"
                    class="p-4 h-[480px] overflow-y-auto font-mono text-xs space-y-1 scroll-smooth"
                  >
                    <div
                      v-for="(entry, idx) in gatewayLogs"
                      :key="idx"
                      class="flex gap-3 leading-relaxed"
                    >
                      <span class="shrink-0 text-gray-600">{{ entry.time }}</span>
                      <span
                        class="shrink-0 w-16"
                        :class="{
                          'text-gray-400': entry.level === 'INFO',
                          'text-yellow-400': entry.level === 'WARNING',
                          'text-red-400': entry.level === 'ERROR',
                        }"
                      >{{ entry.level }}</span>
                      <span
                        class="break-all"
                        :class="{
                          'text-gray-300': entry.level === 'INFO',
                          'text-yellow-300': entry.level === 'WARNING',
                          'text-red-300': entry.level === 'ERROR',
                        }"
                      >{{ entry.message }}</span>
                    </div>
                  </div>
                </div>
              </div>
            </template>
          </UTabs>
        </div>
      </template>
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
              <span class="font-medium text-highlighted">
                {{ player.player_name }}
              </span>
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

    <!-- Disconnect Confirm Modal -->
    <UModal v-model:open="isDisconnectConfirmOpen">
      <template #content>
        <div class="p-5">
          <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center">
              <UIcon
                name="i-lucide-power"
                class="size-5 text-red-600"
              />
            </div>
            <h3 class="text-base font-semibold text-highlighted">
              Disconnect
            </h3>
          </div>
          <p class="text-sm text-muted mb-4">
            The trading bot will shut down shortly. Status will update automatically.
          </p>
          <div class="flex justify-end gap-2">
            <UButton
              color="neutral"
              variant="outline"
              size="sm"
              @click="isDisconnectConfirmOpen = false"
            >
              Cancel
            </UButton>
            <UButton
              color="error"
              size="sm"
              :loading="stoppingContainer"
              @click="async () => { isDisconnectConfirmOpen = false; await stopContainer() }"
            >
              <UIcon
                v-if="!stoppingContainer"
                name="i-lucide-power"
                class="size-4 mr-1"
              />
              Disconnect
            </UButton>
          </div>
        </div>
      </template>
    </UModal>

    <!-- Connect Modal -->
    <IBLoginModal
      v-model:open="isLoginModalOpen"
      :user-id="userId"
      :is-admin="isAdmin"
      :connection-name="connectionName"
      connection-type="fargate"
      submit-only
      @submit="handleFormSubmit"
    />

    <!-- Connection Progress Modal -->
    <IBConnectionProgressModal
      v-model:open="isConnectionProgressOpen"
      :user-id="userId"
      :form-data="connectionProgressFormData"
      @success="handleConnectionSuccess"
    />

    <!-- Generated Trades Modal -->
    <GeneratedTradesModal
      v-model:open="isTradesModalOpen"
      :trades="tradesData"
      :user-id="userId"
      :connection-id="connectionId"
      :account-id="accountId"
      :net-liquidation="account?.net_liquidation"
      :loading="generatingTrades"
      :connected="connectionStatus === 'connected'"
      @success="handleTradesPlaced"
    />
  </div>
</template>
