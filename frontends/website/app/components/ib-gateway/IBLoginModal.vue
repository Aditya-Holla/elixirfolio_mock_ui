<script setup lang="ts">
const props = withDefaults(defineProps<{
  connectionType?: 'fargate' | 'ec2'
  userId?: number | null
  connectionName?: string
  ibUsername?: string
  submitOnly?: boolean
  isAdmin?: boolean
}>(), {
  connectionType: 'fargate',
  userId: null,
  connectionName: '',
  ibUsername: '',
  submitOnly: false,
  isAdmin: false,
})

const open = defineModel('open', { type: Boolean, required: true })
const emit = defineEmits(['success', 'close', 'submit'])

const toast = useToast()
const isLoading = ref(false)
const waitingForConnection = ref(false)
const focusedField = ref<string | null>(null)

const formData = reactive({
  name: '',
  ib_username: '',
  ib_password: '',
  is_live: true,
  custodian_slug: '',
})

const formErrors = ref<Record<string, string[]>>({})

const isStopping = ref(false)

const stopContainer = async () => {
  isStopping.value = true
  try {
    await usePost('/ib-gateway/trading-bots/stop', {})

    toast.add({
      title: 'Stopped',
      description: 'Container has been stopped.',
      color: 'success',
    })
  }
  catch (err) {
    console.error('Stop error:', err)
    toast.add({
      title: 'Error',
      description: 'Failed to stop the container.',
      color: 'error',
    })
  }
  finally {
    isStopping.value = false
    waitingForConnection.value = false

    open.value = false
    emit('close')
  }
}

const onClose = () => {
  if (isLoading.value || waitingForConnection.value) {
    return // Prevent closing while connecting
  }
  open.value = false
  emit('close')
}

const resetForm = () => {
  formData.name = ''
  formData.ib_username = ''
  formData.ib_password = ''
  formData.is_live = true
  formData.custodian_slug = ''
  formErrors.value = {}
  focusedField.value = null
  isLoading.value = false
  waitingForConnection.value = false
}

const handleSubmit = async () => {
  if (isLoading.value || waitingForConnection.value) return

  if (props.submitOnly) {
    emit('submit', { ...formData })
    open.value = false
    return
  }

  isLoading.value = true
  formErrors.value = {}

  try {
    const endpoint = props.connectionType === 'fargate'
      ? '/ib-gateway/trading-bots/start'
      : '/ib-gateway/ec2/start'

    const { data, error } = await usePost(endpoint, {
      name: formData.name,
      ib_username: formData.ib_username,
      ib_password: formData.ib_password,
      custodian_slug: formData.custodian_slug,
      is_live: props.isAdmin ? formData.is_live : undefined,
    })

    if (error) {
      const response = error.data

      if (response?.errors) {
        formErrors.value = response.errors
      }

      toast.add({
        title: 'Login Failed',
        description: response?.message || 'Failed to connect to Interactive Broker',
        color: 'error',
      })

      isLoading.value = false
      return
    }

    if (data?.success) {
      // Switch to waiting state
      isLoading.value = false
      waitingForConnection.value = true

      toast.add({
        title: 'Connecting',
        description: 'Waiting for Interactive Broker connection...',
        color: 'info',
      })

      // The trading page will handle the connection-status event
      // and emit success to close this modal
    }
  }
  catch (err) {
    console.error('Login error:', err)
    toast.add({
      title: 'Error',
      description: 'An unexpected error occurred',
      color: 'error',
    })
    isLoading.value = false
    waitingForConnection.value = false
  }
}

// Pre-fill fields when modal opens, reset when it closes
watch(open, (newValue) => {
  if (newValue) {
    formData.name = props.connectionName || ''
    formData.ib_username = props.ibUsername || ''
  }
  else {
    resetForm()
  }
})
</script>

<template>
  <UModal
    v-model:open="open"
    title="Interactive Brokers Login"
    description="Connect your Interactive Brokers account"
    :ui="{
      content: 'max-w-md bg-transparent shadow-none',
      overlay: 'bg-black/40 backdrop-blur-sm',
    }"
    :close="false"
    :prevent-close="isLoading || waitingForConnection"
    :dismissible="!isLoading && !waitingForConnection"
  >
    <template #content>
      <div class="relative">
        <!-- Gradient glow effect behind modal -->
        <div class="absolute -inset-4 bg-linear-to-r from-primary/10 via-secondary/10 to-primary/10 rounded-3xl blur-2xl opacity-60 animate-pulse" />

        <!-- Modal container -->
        <div class="relative bg-default border border-default rounded-xl overflow-hidden shadow-2xl">
          <!-- Animated top border gradient -->
          <div class="absolute top-0 left-0 right-0 h-0.5 bg-linear-to-r from-transparent via-primary to-transparent" />

          <!-- Header -->
          <div class="px-6 pt-6 pb-4 border-b border-default">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-3">
                <div class="relative">
                  <div class="absolute inset-0 bg-primary/20 rounded-lg blur-md" />
                  <div class="relative w-10 h-10 bg-primary/10 rounded-lg flex items-center justify-center border border-primary/20">
                    <UIcon
                      name="i-lucide-link"
                      class="size-5 text-primary"
                    />
                  </div>
                </div>
                <div>
                  <h2 class="text-lg font-semibold text-highlighted">
                    Connect Account
                  </h2>
                  <p class="text-sm text-muted">
                    Link your trading account
                  </p>
                </div>
              </div>
              <button
                v-if="!isLoading && !waitingForConnection"
                type="button"
                class="w-8 h-8 flex items-center justify-center rounded-lg hover:bg-elevated transition-all duration-200 hover:scale-110"
                @click="onClose"
              >
                <UIcon
                  name="i-lucide-x"
                  class="size-4 text-muted"
                />
              </button>
            </div>
          </div>

          <!-- Waiting for Connection State -->
          <div
            v-if="waitingForConnection"
            class="p-6"
          >
            <div class="flex flex-col items-center justify-center py-8 space-y-4">
              <!-- Animated connection graphic -->
              <div class="relative">
                <div
                  class="absolute inset-0 w-20 h-20 rounded-full border-2 border-primary/20 animate-ping"
                  style="animation-duration: 2s;"
                />
                <div
                  class="absolute inset-2 w-16 h-16 rounded-full border-2 border-primary/30 animate-ping"
                  style="animation-duration: 2s; animation-delay: 0.5s;"
                />
                <div class="relative w-20 h-20 flex items-center justify-center">
                  <svg
                    class="w-20 h-20 animate-spin"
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
                      name="i-lucide-link"
                      class="size-6 text-primary"
                    />
                  </div>
                </div>
              </div>

              <div class="text-center">
                <h3 class="text-lg font-semibold text-highlighted mb-1">
                  Establishing Connection
                </h3>
                <p class="text-sm text-muted">
                  Please wait while we connect to Interactive Broker...
                </p>
              </div>

              <!-- Progress dots -->
              <div class="flex gap-2">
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

            <div class="flex justify-end pt-4 border-t border-default">
              <UButton
                color="error"
                variant="outline"
                :loading="isStopping"
                :disabled="isStopping"
                @click="stopContainer"
              >
                Stop & Close
              </UButton>
            </div>
          </div>

          <!-- Form -->
          <form
            v-else
            class="p-6 space-y-5"
            @submit.prevent="handleSubmit"
          >
            <!-- Custodian Field -->
            <div class="space-y-1.5">
              <label class="flex items-center gap-2 text-sm font-medium text-default">
                <UIcon
                  name="i-lucide-building-2"
                  class="size-4 text-muted"
                />
                Custodian
                <span class="text-error">*</span>
              </label>
              <TradingCustodianSelector v-model="formData.custodian_slug" />
              <p
                v-if="formErrors.custodian_slug?.[0]"
                class="text-sm text-error"
              >
                {{ formErrors.custodian_slug[0] }}
              </p>
            </div>

            <!-- Connection Name Field -->
            <div class="space-y-1.5">
              <label class="flex items-center gap-2 text-sm font-medium text-default">
                <UIcon
                  name="i-lucide-user"
                  class="size-4 text-muted"
                />
                Connection Name
                <span class="text-error">*</span>
              </label>
              <div
                class="relative transition-all duration-300"
                :class="{ 'scale-[1.02]': focusedField === 'name' }"
              >
                <div
                  class="absolute -inset-0.5 bg-primary/20 rounded-lg blur transition-opacity duration-300"
                  :class="focusedField === 'name' ? 'opacity-100' : 'opacity-0'"
                />
                <input
                  v-model="formData.name"
                  type="text"
                  placeholder="Enter connection name"
                  required
                  :disabled="isLoading"
                  class="relative w-full px-4 py-3 bg-elevated border border-default rounded-lg text-highlighted placeholder-dimmed outline-none transition-all duration-200 focus:border-primary focus:bg-default disabled:opacity-50"
                  @focus="focusedField = 'name'"
                  @blur="focusedField = null"
                >
              </div>
              <p
                v-if="formErrors.name?.[0]"
                class="text-sm text-error"
              >
                {{ formErrors.name[0] }}
              </p>
            </div>

            <!-- IB Username Field -->
            <div class="space-y-1.5">
              <label class="flex items-center gap-2 text-sm font-medium text-default">
                <UIcon
                  name="i-lucide-hash"
                  class="size-4 text-muted"
                />
                IB Username
                <span class="text-error">*</span>
              </label>
              <div
                class="relative transition-all duration-300"
                :class="{ 'scale-[1.02]': focusedField === 'ib_username' && !ibUsername }"
              >
                <div
                  class="absolute -inset-0.5 bg-primary/20 rounded-lg blur transition-opacity duration-300"
                  :class="focusedField === 'ib_username' && !ibUsername ? 'opacity-100' : 'opacity-0'"
                />
                <input
                  v-model="formData.ib_username"
                  type="text"
                  placeholder="Enter your IB username"
                  required
                  :disabled="isLoading || !!ibUsername"
                  :readonly="!!ibUsername"
                  class="relative w-full px-4 py-3 bg-elevated border border-default rounded-lg text-highlighted placeholder-dimmed outline-none transition-all duration-200 font-mono disabled:opacity-70 disabled:cursor-not-allowed"
                  :class="!ibUsername ? 'focus:border-primary focus:bg-default' : 'cursor-not-allowed'"
                  @focus="focusedField = 'ib_username'"
                  @blur="focusedField = null"
                >
              </div>
              <p
                v-if="formErrors.ib_username?.[0]"
                class="text-sm text-error"
              >
                {{ formErrors.ib_username[0] }}
              </p>
            </div>

            <!-- IB Password Field -->
            <div class="space-y-1.5">
              <label class="flex items-center gap-2 text-sm font-medium text-default">
                <UIcon
                  name="i-lucide-lock"
                  class="size-4 text-muted"
                />
                IB Password
                <span class="text-error">*</span>
              </label>
              <div
                class="relative transition-all duration-300"
                :class="{ 'scale-[1.02]': focusedField === 'ib_password' }"
              >
                <div
                  class="absolute -inset-0.5 bg-primary/20 rounded-lg blur transition-opacity duration-300"
                  :class="focusedField === 'ib_password' ? 'opacity-100' : 'opacity-0'"
                />
                <input
                  v-model="formData.ib_password"
                  type="password"
                  placeholder="Enter your IB password"
                  required
                  :disabled="isLoading"
                  class="relative w-full px-4 py-3 bg-elevated border border-default rounded-lg text-highlighted placeholder-dimmed outline-none transition-all duration-200 focus:border-primary focus:bg-default disabled:opacity-50"
                  @focus="focusedField = 'ib_password'"
                  @blur="focusedField = null"
                >
              </div>
              <p
                v-if="formErrors.ib_password?.[0]"
                class="text-sm text-error"
              >
                {{ formErrors.ib_password[0] }}
              </p>
            </div>

            <!-- Live / Paper Account Toggle (admin only) -->
            <div
              v-if="isAdmin"
              class="space-y-1.5"
            >
              <label class="flex items-center gap-2 text-sm font-medium text-default">
                <UIcon
                  name="i-lucide-toggle-left"
                  class="size-4 text-muted"
                />
                Account Type
              </label>
              <div class="flex gap-2">
                <button
                  type="button"
                  :disabled="isLoading"
                  class="flex-1 flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border text-sm font-medium transition-all duration-200 disabled:opacity-50"
                  :class="!formData.is_live
                    ? 'bg-blue-500/10 border-blue-500 text-blue-600'
                    : 'bg-elevated border-default text-muted hover:border-accented'"
                  @click="formData.is_live = false"
                >
                  <UIcon
                    name="i-lucide-flask-conical"
                    class="size-4"
                  />
                  Paper
                </button>
                <button
                  type="button"
                  :disabled="isLoading"
                  class="flex-1 flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border text-sm font-medium transition-all duration-200 disabled:opacity-50"
                  :class="formData.is_live
                    ? 'bg-green-500/10 border-green-500 text-green-600'
                    : 'bg-elevated border-default text-muted hover:border-accented'"
                  @click="formData.is_live = true"
                >
                  <UIcon
                    name="i-lucide-trending-up"
                    class="size-4"
                  />
                  Live
                </button>
              </div>
            </div>

            <!-- Security note -->
            <div class="flex items-start gap-3 p-3 bg-elevated rounded-lg border border-default">
              <UIcon
                name="i-lucide-shield-check"
                class="size-5 text-green-600 mt-0.5 shrink-0"
              />
              <p class="text-xs text-muted leading-relaxed">
                Your credentials are encrypted and securely transmitted. We never store your password in plain text.
              </p>
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-3 pt-2">
              <button
                type="button"
                class="flex-1 px-4 py-2.5 bg-elevated hover:bg-accented border border-default rounded-lg text-sm text-default font-medium transition-all duration-200 hover:scale-[1.02]"
                :disabled="isLoading"
                @click="onClose"
              >
                Cancel
              </button>
              <button
                type="submit"
                :disabled="isLoading"
                class="flex-1 relative group px-4 py-2.5 rounded-lg text-sm font-medium text-white overflow-hidden transition-all duration-200 hover:scale-[1.02] disabled:opacity-50 disabled:cursor-not-allowed"
              >
                <div class="absolute inset-0 bg-primary transition-all duration-200" />
                <div
                  v-if="!isLoading"
                  class="absolute inset-0 opacity-0 group-hover:opacity-100 transition-opacity duration-300"
                >
                  <div class="absolute inset-0 bg-linear-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover:translate-x-full transition-transform duration-700" />
                </div>
                <span class="relative flex items-center justify-center gap-2">
                  <UIcon
                    v-if="isLoading"
                    name="i-lucide-loader-circle"
                    class="size-4 animate-spin"
                  />
                  {{ isLoading ? 'Connecting...' : 'Connect Account' }}
                  <UIcon
                    v-if="!isLoading"
                    name="i-lucide-arrow-right"
                    class="size-4 group-hover:translate-x-0.5 transition-transform"
                  />
                </span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </template>
  </UModal>
</template>
