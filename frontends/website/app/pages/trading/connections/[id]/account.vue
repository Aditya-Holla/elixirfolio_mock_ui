<script setup lang="ts">
definePageMeta({ middleware: ['trading-access'] })

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const connectionId = Number(route.params.id)
const userId = authStore.user?.id

const { data } = useResource(`/snaptrade-users/${userId}/connections/${connectionId}/account`)

const snaptradeAccount = computed(() => data.value as Record<string, unknown> | null)

provide('snaptradeAccount', snaptradeAccount)

const tabItems = computed(() => [
  { id: 'allocations', label: 'Allocations', slot: 'allocations', isPermanent: true },
  { id: 'positions', label: 'Positions', slot: 'positions', isPermanent: true },
  { id: 'trades', label: 'Trades', slot: 'trades', isPermanent: true },
])

const { currentTab, tabs } = useTabs(tabItems)

const allocationVersion = ref(0)
const onAllocationsChanged = () => allocationVersion.value++

const tradeVersion = ref(0)
const onTradesPlaced = () => tradeVersion.value++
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
    <div class="absolute top-20 left-1/4 w-96 h-96 bg-(--ui-primary)/5 rounded-full blur-3xl animate-pulse" />
    <div
      class="absolute bottom-20 right-1/4 w-80 h-80 bg-secondary/5 rounded-full blur-3xl animate-pulse"
      style="animation-delay: 1s;"
    />

    <div class="relative z-10 container mx-auto px-4 py-8">
      <!-- Breadcrumb -->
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
        <span class="text-sm font-medium text-highlighted">
          Account
        </span>
      </div>

      <!-- Account Details Card -->
      <TradingSnaptradeAccountDetails
        :connection-id="connectionId"
        :account-id="(snaptradeAccount?.account_id as string) ?? ''"
        :account-name="(snaptradeAccount?.account_name as string) ?? ''"
        :institution-account-id="(snaptradeAccount?.institution_account_id as string) ?? ''"
        :trade-version="tradeVersion"
      />

      <!-- Tabs Section -->
      <div class="bg-elevated border border-default rounded-xl shadow-sm overflow-hidden max-w-6xl mx-auto">
        <UTabs
          v-model="currentTab"
          :items="tabs"
          variant="link"
          :unmount-on-hide="false"
          :ui="{ list: 'border-b border-default px-4', content: 'p-0' }"
        >
          <template #allocations>
            <div class="p-6">
              <TradingSnaptradeAllocations
                :connection-id="connectionId"
                @allocations-changed="onAllocationsChanged"
                @trades-placed="onTradesPlaced"
              />
            </div>
          </template>

          <template #positions>
            <div class="p-6">
              <TradingSnaptradePositions
                :connection-id="connectionId"
                :allocation-version="allocationVersion"
              />
            </div>
          </template>

          <template #trades>
            <div class="p-6">
              <TradingSnaptradeTrades
                :connection-id="connectionId"
                :trade-version="tradeVersion"
              />
            </div>
          </template>
        </UTabs>
      </div>
    </div>
  </div>
</template>
