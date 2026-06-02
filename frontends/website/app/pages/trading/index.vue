<script setup lang="ts">
definePageMeta({ middleware: ['trading-access'] })

const { isOpen: isComplianceOpen, requireAcknowledgement: requireCompliance, acknowledge: acknowledgeCompliance } = useTradingCompliance()

const isLoginModalOpen = ref(false)
const isCustodianModalOpen = ref(false)
const isConnectionProgressOpen = ref(false)
const connectionProgressFormData = ref<{ name: string, ib_username: string, ib_password: string, is_live: boolean } | null>(null)
const userId = ref<number | null>(null)
const isAdmin = ref(false)
const selectedConnectionName = ref('')

const connections = ref<Record<string, unknown>[]>([])
const loadingConnections = ref(false)

const router = useRouter()
const isLoggedIn = computed(() => !!userId.value)

const getAuthUser = async () => {
  try {
    const { data, error } = await useGet('/me')
    if (!error && data?.data) {
      const user = data.data
      userId.value = user.id
      isAdmin.value = Array.isArray(user.roles) && user.roles.includes('admin')
    }
  }
  catch (error) {
    console.error('Error fetching user:', error)
  }
}

const fetchConnections = async () => {
  if (!userId.value) return

  loadingConnections.value = true
  try {
    const { data, error } = await useGet(`/ib-users/${userId.value}/connections`)

    if (!error && data?.data) {
      connections.value = data.data
    }
  }
  catch (err) {
    console.error('Failed to fetch connections:', err)
  }
  finally {
    loadingConnections.value = false
  }
}

const openConnectModal = (connectionName: string = '') => {
  selectedConnectionName.value = connectionName
  requireCompliance(() => (isCustodianModalOpen.value = true))
}

const isSnaptradeRedirecting = ref(false)
const isSnaptradeSetupOpen = ref(false)
const snaptradeCallbackStatus = ref('')
const snaptradeCallbackConnectionId = ref('')
const snaptradeCallbackSnaptradeUserId = ref('')

const route = useRoute()
const checkSnaptradeCallback = () => {
  const { status, connection_id } = route.query
  if (status === 'SUCCESS' && connection_id) {
    snaptradeCallbackStatus.value = status as string
    snaptradeCallbackConnectionId.value = connection_id as string
    snaptradeCallbackSnaptradeUserId.value = sessionStorage.getItem('snaptrade_user_id') ?? ''
    sessionStorage.removeItem('snaptrade_user_id')
    isSnaptradeSetupOpen.value = true
  }
}

const handleSnaptradeSetupDone = (connectionId: number) => {
  isSnaptradeSetupOpen.value = false
  router.push(`/trading/connections/${connectionId}/account`)
}

const handleCustodianSelect = async (custodian: { id: number, slug: string, name: string }) => {
  isCustodianModalOpen.value = false

  if (custodian.slug === 'interactive-broker') {
    isLoginModalOpen.value = true
    return
  }

  isSnaptradeRedirecting.value = true
  try {
    const { data, error } = await usePost(`/snaptrade-users/${userId.value}/connections`, {
      custodian_id: custodian.id,
    })
    if (!error && data?.redirect_uri) {
      sessionStorage.setItem('snaptrade_user_id', data.snaptrade_user_id)
      window.location.href = data.redirect_uri
    }
  }
  catch (err) {
    console.error('Failed to initiate SnapTrade connection:', err)
  }
  finally {
    isSnaptradeRedirecting.value = false
  }
}

const handleFormSubmit = (data: { name: string, ib_username: string, ib_password: string, is_live: boolean }) => {
  isLoginModalOpen.value = false
  connectionProgressFormData.value = data
  isConnectionProgressOpen.value = true
}

const handleConnectionSuccess = (newConnectionId: number) => {
  router.push(`/trading/connections/${newConnectionId}`)
}

const onConnectionEdited = (id: number, newName: string, ibUsername: string) => {
  const c = connections.value.find(c => c.id === id)
  if (c) {
    c.name = newName
    c.ib_username = ibUsername
  }
}

const onConnectionDeleted = (id: number) => {
  connections.value = connections.value.filter(c => c.id !== id)
}

onMounted(async () => {
  await getAuthUser()
  checkSnaptradeCallback()
  fetchConnections()
})
</script>

<template>
  <div class="min-h-screen bg-default relative overflow-hidden">
    <!-- Subtle background pattern -->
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
      class="absolute top-1/2 right-1/6 w-64 h-64 bg-green-500/5 rounded-full blur-3xl animate-pulse"
      style="animation-delay: 2s;"
    />

    <!-- Main content -->
    <div class="relative z-10 container mx-auto px-4 py-10">
      <!-- Header -->
      <div class="flex items-center justify-between mb-10">
        <div class="flex items-center gap-4">
          <div class="relative group">
            <div class="absolute inset-0 bg-primary/20 rounded-xl blur-lg group-hover:blur-xl transition-all duration-300" />
            <div class="relative w-12 h-12 bg-primary/10 rounded-xl flex items-center justify-center border border-primary/20 transition-transform duration-300 group-hover:scale-105">
              <UIcon
                name="i-lucide-candlestick-chart"
                class="size-6 text-primary"
              />
            </div>
          </div>
          <div>
            <h1 class="text-2xl font-semibold text-highlighted">
              Trading
            </h1>
            <p class="text-muted text-sm mt-0.5">
              Connect and manage your trading accounts
            </p>
          </div>
        </div>

        <UButton
          color="primary"
          class="transition-transform duration-200 hover:scale-105"
          :disabled="!isLoggedIn"
          @click="openConnectModal()"
        >
          <UIcon
            name="i-lucide-plus"
            class="size-4 mr-1.5"
          />
          New Connection
        </UButton>
      </div>

      <!-- Loading connections -->
      <div
        v-if="loadingConnections"
        class="flex justify-center py-16"
      >
        <UIcon
          name="i-lucide-loader-circle"
          class="size-8 text-primary animate-spin"
        />
      </div>

      <!-- Saved Connections -->
      <div
        v-else-if="connections.length > 0"
      >
        <h2 class="text-lg font-semibold text-highlighted mb-4">
          Saved Connections
        </h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
          <TradingConnectionCard
            v-for="(connection, index) in connections"
            :key="(connection.id as number)"
            :connection="connection"
            :style="{ animationDelay: `${index * 100}ms` }"
            @edit="onConnectionEdited"
            @delete="onConnectionDeleted"
          />
        </div>
      </div>

      <!-- Empty State (no connections) -->
      <div
        v-else
        class="flex items-center justify-center py-20"
      >
        <div class="text-center max-w-md">
          <div class="relative mb-8 inline-block">
            <div class="absolute inset-0 w-28 h-28 mx-auto">
              <div
                class="absolute inset-0 rounded-full border-2 border-dashed border-accented animate-spin"
                style="animation-duration: 20s;"
              />
              <div
                class="absolute inset-4 rounded-full border-2 border-dashed border-default animate-spin"
                style="animation-duration: 15s; animation-direction: reverse;"
              />
            </div>
            <div class="relative w-28 h-28 mx-auto flex items-center justify-center">
              <div class="absolute inset-0 bg-elevated rounded-full border border-default" />
              <div class="relative">
                <UIcon
                  name="i-lucide-unplug"
                  class="size-12 text-dimmed"
                />
              </div>
            </div>
          </div>

          <h2 class="text-xl font-semibold text-highlighted mb-2">
            No Connections Yet
          </h2>
          <p class="text-muted mb-8 leading-relaxed">
            Connect your Interactive Broker account to start managing your portfolio and executing trades in real-time.
          </p>

          <button
            class="group relative px-8 py-4 rounded-xl font-medium text-white overflow-hidden transition-all duration-300 hover:scale-105 hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100"
            :disabled="!isLoggedIn"
            @click="openConnectModal()"
          >
            <div class="absolute inset-0 bg-primary transition-all duration-200" />
            <div class="absolute inset-0 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
              <div class="absolute inset-0 bg-linear-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover:translate-x-full transition-transform duration-700" />
            </div>
            <div class="absolute inset-0 bg-primary blur-xl opacity-30 group-hover:opacity-50 transition-opacity" />
            <span class="relative flex items-center gap-3">
              <UIcon
                name="i-lucide-link"
                class="size-5"
              />
              New Connection
              <UIcon
                name="i-lucide-arrow-right"
                class="size-5 group-hover:translate-x-1 transition-transform"
              />
            </span>
          </button>

          <div class="mt-12 grid grid-cols-3 gap-6">
            <div class="text-center group">
              <div class="w-10 h-10 mx-auto mb-3 rounded-lg bg-primary/10 flex items-center justify-center transition-transform duration-300 group-hover:scale-110 group-hover:bg-primary/20">
                <UIcon
                  name="i-lucide-shield-check"
                  class="size-5 text-primary"
                />
              </div>
              <p class="text-xs text-muted">
                Secure Connection
              </p>
            </div>
            <div class="text-center group">
              <div class="w-10 h-10 mx-auto mb-3 rounded-lg bg-secondary/10 flex items-center justify-center transition-transform duration-300 group-hover:scale-110 group-hover:bg-secondary/20">
                <UIcon
                  name="i-lucide-zap"
                  class="size-5 text-secondary"
                />
              </div>
              <p class="text-xs text-muted">
                Real-time Data
              </p>
            </div>
            <div class="text-center group">
              <div class="w-10 h-10 mx-auto mb-3 rounded-lg bg-green-500/10 flex items-center justify-center transition-transform duration-300 group-hover:scale-110 group-hover:bg-green-500/20">
                <UIcon
                  name="i-lucide-refresh-cw"
                  class="size-5 text-green-600"
                />
              </div>
              <p class="text-xs text-muted">
                Auto Sync
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- SnapTrade Setup Modal -->
    <TradingSnaptradeSetupModal
      :open="isSnaptradeSetupOpen"
      :user-id="userId"
      :status="snaptradeCallbackStatus"
      :connection-id="snaptradeCallbackConnectionId"
      :snaptrade-user-id="snaptradeCallbackSnaptradeUserId"
      @done="handleSnaptradeSetupDone"
    />

    <!-- Compliance Disclaimer Modal -->
    <TradingComplianceModal
      :open="isComplianceOpen"
      @acknowledge="acknowledgeCompliance"
    />

    <!-- Custodian Selector Modal -->
    <TradingCustodianModal
      :open="isCustodianModalOpen"
      :is-admin="isAdmin"
      @select="handleCustodianSelect"
      @close="isCustodianModalOpen = false"
    />

    <!-- Connect Account Modal -->
    <IBLoginModal
      v-model:open="isLoginModalOpen"
      :user-id="userId"
      :is-admin="isAdmin"
      :connection-name="selectedConnectionName"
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
  animation: fade-in 0.5s ease-out forwards;
  opacity: 0;
}
</style>
