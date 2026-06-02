<script setup lang="ts">
const props = defineProps<{ connectionId: number, accountId: string, accountName?: string, institutionAccountId?: string, tradeVersion?: number }>()

const authStore = useAuthStore()
const userId = authStore.user?.id

const baseUrl = `/snaptrade-users/${userId}/connections/${props.connectionId}`

const { data, pending, refresh } = useResource(`${baseUrl}/account-details`)

const syncing = ref(false)

const handleRefresh = async () => {
  syncing.value = true
  await usePost(`${baseUrl}/account-details/sync`)
  await refresh()
  syncing.value = false
}

watch(() => props.tradeVersion, (val, oldVal) => {
  if (val !== undefined && val !== oldVal) {
    handleRefresh()
  }
})

interface Balance {
  currency: { id: string, code: string, name: string }
  cash: number
  buying_power: number
}

interface BalanceResult {
  balances: Balance[]
  net_liquidation: number
}

const result = computed(() => data.value as BalanceResult | null)

const primaryBalance = computed(() =>
  result.value?.balances?.find(b => b.currency.code === 'USD') ?? result.value?.balances?.[0] ?? null,
)

const formatCurrency = (value: number, code = 'USD') =>
  new Intl.NumberFormat('en-US', { style: 'currency', currency: code, minimumFractionDigits: 2 }).format(value)
</script>

<template>
  <div class="relative group mb-8 max-w-6xl mx-auto">
    <div class="absolute -inset-0.5 bg-linear-to-r from-primary/20 to-green-500/20 rounded-2xl blur opacity-0 group-hover:opacity-100 transition-opacity duration-500" />
    <div class="relative bg-elevated border border-default rounded-xl p-6 shadow-sm">
      <!-- Header -->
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
          </div>
        </div>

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

      <!-- Stats grid -->
      <div
        v-if="pending && !result"
        class="grid grid-cols-3 gap-4"
      >
        <div
          v-for="n in 3"
          :key="n"
          class="bg-default rounded-lg p-4 border border-default animate-pulse"
        >
          <div class="h-3 w-20 bg-border rounded mb-3" />
          <div class="h-6 w-28 bg-border rounded" />
        </div>
      </div>

      <div
        v-else
        class="grid grid-cols-3 gap-4"
      >
        <div class="bg-default rounded-lg p-4 border border-default">
          <p class="text-xs text-dimmed uppercase tracking-wide mb-1">
            Account
          </p>
          <p
            class="text-lg font-semibold text-highlighted truncate"
            :title="accountName || institutionAccountId || accountId"
          >
            {{ accountName || institutionAccountId || accountId }}
          </p>
          <p
            v-if="accountName && institutionAccountId"
            class="text-xs text-dimmed font-mono truncate mt-0.5"
            :title="institutionAccountId"
          >
            {{ institutionAccountId }}
          </p>
        </div>

        <div class="bg-default rounded-lg p-4 border border-default">
          <p class="text-xs text-dimmed uppercase tracking-wide mb-1">
            Net Liquidation
          </p>
          <p class="text-lg font-semibold text-green-600">
            {{ result ? formatCurrency(result.net_liquidation, primaryBalance?.currency.code) : '—' }}
          </p>
        </div>

        <div class="bg-default rounded-lg p-4 border border-default">
          <p class="text-xs text-dimmed uppercase tracking-wide mb-1">
            Available Cash
          </p>
          <p class="text-lg font-semibold text-primary">
            {{ primaryBalance ? formatCurrency(primaryBalance.cash, primaryBalance.currency.code) : '—' }}
          </p>
        </div>
      </div>
    </div>
  </div>
</template>
