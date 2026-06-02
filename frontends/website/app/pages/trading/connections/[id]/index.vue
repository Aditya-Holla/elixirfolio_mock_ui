<script setup lang="ts">
definePageMeta({ middleware: ['trading-access'] })

const route = useRoute()
const router = useRouter()
const toast = useToast()
const { $echo } = useNuxtApp()

const connectionId = computed(() => Number(route.params.id))
const { connectionStatus, stoppingContainer, setup: setupConnectionStatus, stopContainer, teardown: teardownConnectionStatus } = useIBConnectionStatus(Number(route.params.id))

const isDisconnectConfirmOpen = ref(false)

interface IbUserAccount {
  id: number
  name: string
  account_id: string
  net_liquidation: number
  cash: number
  details_reported_at: string | null
  ib_user_connection_id: number
}

interface IbUserConnection {
  id: number
  name: string
  ib_username: string | null
  accounts: IbUserAccount[]
}

const connection = ref<IbUserConnection | null>(null)
const loading = ref(false)
const userId = ref<number | null>(null)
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

const fetchConnection = async () => {
  if (!userId.value) return

  loading.value = true
  try {
    const { data, error } = await useGet(`/ib-users/${userId.value}/connections/${connectionId.value}`)

    if (!error && data?.data) {
      connection.value = data.data
    }
    else {
      toast.add({ title: 'Error', description: 'Failed to load connection.', color: 'error' })
      router.push('/trading')
    }
  }
  catch (err) {
    console.error('Failed to fetch connection:', err)
    toast.add({ title: 'Error', description: 'Failed to load connection.', color: 'error' })
    router.push('/trading')
  }
  finally {
    loading.value = false
  }
}

const selectAccount = (account: IbUserAccount) => {
  router.push(`/trading/connections/${connectionId.value}/accounts/${account.id}`)
}

const handleFormSubmit = (data: { name: string, ib_username: string, ib_password: string, is_live: boolean }) => {
  isLoginModalOpen.value = false
  connectionProgressFormData.value = data
  isConnectionProgressOpen.value = true
}

const handleConnectionSuccess = () => {
  fetchConnection()
}

const formatCurrency = (value: number | null) => {
  if (value === null || value === undefined) return '—'
  return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', minimumFractionDigits: 2 }).format(value)
}

const setupDataListeners = () => {
  if (!userId.value || !connectionId.value || !$echo) return
  $echo.private(`ib-connection.${userId.value}.${connectionId.value}`)
    .listen('.ib-user-accounts', () => fetchConnection())
    .listen('.account-details-data', () => fetchConnection())
}

watch(connectionStatus, (newStatus, oldStatus) => {
  if (newStatus === 'connected' && oldStatus !== 'connected') {
    fetchConnection()
  }
})

onMounted(async () => {
  await getAuthUser()
  await fetchConnection()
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

    <!-- Floating orbs -->
    <div class="absolute top-20 left-1/4 w-96 h-96 bg-primary/5 rounded-full blur-3xl animate-pulse" />
    <div
      class="absolute bottom-20 right-1/4 w-80 h-80 bg-secondary/5 rounded-full blur-3xl animate-pulse"
      style="animation-delay: 1s;"
    />

    <div
      v-if="connectionStatus === 'disconnected'"
      class="relative z-10 container mx-auto px-4 pt-6"
    >
      <UAlert
        icon="i-lucide-database"
        title="Showing saved data"
        description="The account balances below are from the last time you connected. Connect to IB to see live figures."
        color="warning"
        variant="subtle"
      />
    </div>

    <div class="relative z-10 container mx-auto px-4 py-10">
      <!-- Header -->
      <div class="flex items-center justify-between mb-10">
        <div class="flex items-center gap-4">
          <button
            class="w-9 h-9 flex items-center justify-center rounded-lg bg-elevated border border-default hover:border-accented transition-all duration-200 hover:scale-105"
            @click="router.push('/trading')"
          >
            <UIcon
              name="i-lucide-arrow-left"
              class="size-4 text-muted"
            />
          </button>

          <div class="flex items-center gap-3">
            <div class="relative group">
              <div class="absolute inset-0 bg-primary/20 rounded-xl blur-lg group-hover:blur-xl transition-all duration-300" />
              <div class="relative w-10 h-10 bg-primary/10 rounded-xl flex items-center justify-center border border-primary/20">
                <UIcon
                  name="i-lucide-link"
                  class="size-5 text-primary"
                />
              </div>
            </div>
            <div>
              <h1 class="text-2xl font-semibold text-highlighted">
                {{ connection?.name ?? 'Loading...' }}
              </h1>
              <p class="text-muted text-sm mt-0.5">
                Saved connection
              </p>
            </div>
          </div>
        </div>

        <div class="flex items-center gap-3">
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
            :disabled="!connection || connectionStatus !== 'disconnected'"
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

      <!-- Loading -->
      <div
        v-if="loading"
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
                name="i-lucide-wallet"
                class="size-5 text-primary"
              />
            </div>
          </div>
        </div>
        <p class="text-muted">
          Loading accounts...
        </p>
        <div class="flex gap-2 mt-4">
          <span
            class="w-2 h-2 rounded-full bg-primary animate-bounce"
            style="animation-delay: 0s;"
          />
          <span
            class="w-2 h-2 rounded-full bg-primary animate-bounce"
            style="animation-delay: 0.2s;"
          />
          <span
            class="w-2 h-2 rounded-full bg-primary animate-bounce"
            style="animation-delay: 0.4s;"
          />
        </div>
      </div>

      <template v-else-if="connection">
        <!-- Section header -->
        <div class="text-center mb-10">
          <div class="relative inline-block mb-5">
            <div class="absolute inset-0 bg-green-500/20 rounded-xl blur-lg animate-pulse" />
            <div class="relative w-14 h-14 rounded-xl bg-green-100 flex items-center justify-center">
              <UIcon
                name="i-lucide-wallet"
                class="size-7 text-green-600"
              />
            </div>
          </div>
          <h2 class="text-2xl font-semibold text-highlighted mb-2">
            Trading Accounts
          </h2>
          <p class="text-muted max-w-md mx-auto">
            Accounts linked to this connection
          </p>
        </div>

        <!-- No accounts -->
        <div
          v-if="connection.accounts.length === 0"
          class="flex items-center justify-center py-16"
        >
          <div class="text-center max-w-md">
            <p class="text-muted mb-6 leading-relaxed">
              No trading accounts have been linked to this connection yet. Connect to IB to load accounts.
            </p>
            <UButton
              color="primary"
              size="lg"
              :disabled="connectionStatus !== 'disconnected'"
              @click="isLoginModalOpen = true"
            >
              <UIcon
                name="i-lucide-plug"
                class="size-4 mr-1.5"
              />
              Connect to IB
            </UButton>
          </div>
        </div>

        <!-- Accounts grid -->
        <div
          v-else
          class="grid gap-4 md:grid-cols-3 max-w-4xl mx-auto mb-8"
        >
          <div
            v-for="(account, index) in connection.accounts"
            :key="account.account_id"
            class="group relative animate-fade-in cursor-pointer"
            :style="{ animationDelay: `${index * 100}ms` }"
            @click="selectAccount(account)"
          >
            <div class="absolute -inset-0.5 bg-primary/30 rounded-xl blur opacity-0 group-hover:opacity-50 transition-opacity duration-300" />

            <div class="relative rounded-xl p-5 transition-all duration-200 border-2 bg-default border-default hover:border-accented hover:shadow-sm hover:scale-[1.01]">
              <h3 class="text-base font-semibold text-highlighted mb-1">
                {{ account.name || 'Trading Account' }}
              </h3>
              <p class="text-sm text-muted font-mono mb-4">
                {{ account.account_id }}
              </p>

              <div class="space-y-2.5">
                <div class="flex items-center justify-between">
                  <span class="text-sm text-muted">Net Liquidation</span>
                  <span class="text-sm font-semibold text-green-600">
                    {{ formatCurrency(account.net_liquidation) }}
                  </span>
                </div>
                <div class="h-px bg-border" />
                <div class="flex items-center justify-between">
                  <span class="text-sm text-muted">Available Cash</span>
                  <span class="text-sm font-medium text-highlighted">
                    {{ formatCurrency(account.cash) }}
                  </span>
                </div>
              </div>

              <div
                v-if="account.net_liquidation > 0"
                class="mt-4"
              >
                <div class="flex items-center justify-between text-xs text-dimmed mb-1.5">
                  <span>Invested</span>
                  <span>{{ Math.round(((account.net_liquidation - account.cash) / account.net_liquidation) * 100) }}%</span>
                </div>
                <div class="h-1.5 bg-elevated rounded-full overflow-hidden">
                  <div
                    class="h-full rounded-full bg-primary transition-all duration-700 ease-out"
                    :style="{ width: `${((account.net_liquidation - account.cash) / account.net_liquidation) * 100}%` }"
                  />
                </div>
              </div>

              <div class="mt-4 pt-3 border-t border-default flex items-center justify-end gap-1 text-xs text-dimmed group-hover:text-primary transition-colors">
                <span>View details</span>
                <UIcon
                  name="i-lucide-arrow-right"
                  class="size-3 group-hover:translate-x-0.5 transition-transform"
                />
              </div>
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div
          v-if="connection.accounts.length > 0"
          class="flex items-center justify-center gap-3 max-w-4xl mx-auto"
        >
          <button
            class="px-6 py-3 bg-elevated hover:bg-accented border border-default rounded-xl text-default font-medium transition-all duration-200 hover:scale-105 flex items-center gap-2"
            @click="router.push('/trading')"
          >
            <UIcon
              name="i-lucide-arrow-left"
              class="size-4"
            />
            Back
          </button>
          <button
            class="group relative px-8 py-3 rounded-xl font-medium text-white overflow-hidden transition-all duration-200 hover:scale-105 hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100"
            :disabled="connectionStatus !== 'disconnected'"
            @click="isLoginModalOpen = true"
          >
            <div class="absolute inset-0 bg-primary transition-all duration-200" />
            <div class="absolute inset-0 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
              <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover:translate-x-full transition-transform duration-700" />
            </div>
            <div class="absolute inset-0 bg-primary blur-xl opacity-30 group-hover:opacity-50 transition-opacity" />
            <span class="relative flex items-center gap-2">
              <UIcon
                name="i-lucide-plug"
                class="size-4"
              />
              Connect
              <UIcon
                name="i-lucide-arrow-right"
                class="size-4 group-hover:translate-x-1 transition-transform"
              />
            </span>
          </button>
        </div>
      </template>
    </div>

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
      :connection-name="connection?.name ?? ''"
      :ib-username="connection?.ib_username ?? ''"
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
  </div>
</template>

<style scoped>
@keyframes fade-in {
  from {
    opacity: 0;
    transform: translateY(10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.animate-fade-in {
  animation: fade-in 0.4s ease-out forwards;
  opacity: 0;
}
</style>
