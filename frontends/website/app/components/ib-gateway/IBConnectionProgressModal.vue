<script setup lang="ts">
interface FormData {
  name: string
  ib_username: string
  ib_password: string
  is_live: boolean
  custodian_slug: string
}

type StepStatus = 'pending' | 'active' | 'done' | 'error'
interface ProvisioningStep { label: string, status: StepStatus, detail: string }
interface GatewayLogEntry { level: 'INFO' | 'WARNING' | 'ERROR', message: string, time: string }

const PROVISIONING_STEPS: ProvisioningStep[] = [
  { label: 'Requesting cloud container', status: 'pending', detail: '' },
  { label: 'Provisioning on AWS', status: 'pending', detail: '' },
  { label: 'IB Gateway launching', status: 'pending', detail: '' },
  { label: 'Connecting to IB markets', status: 'pending', detail: '' },
]

const STAGE_TO_INDEX: Record<string, number> = {
  requesting: 0,
  provisioning: 1,
  running: 2,
}

const props = defineProps<{
  open: boolean
  userId: number | null
  formData: FormData | null
}>()

const emit = defineEmits<{
  'update:open': [value: boolean]
  'success': [connectionId: number]
}>()

const { $echo } = useNuxtApp()
const toast = useToast()

const provisioningSteps = ref<ProvisioningStep[]>(PROVISIONING_STEPS.map(s => ({ ...s })))
const gatewayLogs = ref<GatewayLogEntry[]>([])
const connectionId = ref<number | null>(null)
const isStopping = ref(false)
const logContainerRef = ref<HTMLElement | null>(null)
const logsCopied = ref(false)
const establishedStatus = ref<StepStatus>('pending')
const latestLog = ref<string>('')

// Derive parent-1 status from child steps
const botStatus = computed<StepStatus>(() => {
  const steps = provisioningSteps.value
  if (steps.some(s => s.status === 'error')) return 'error'
  if (steps.every(s => s.status === 'done')) return 'done'
  if (steps.some(s => s.status === 'active' || s.status === 'done')) return 'active'
  return 'pending'
})

function resetState() {
  provisioningSteps.value = PROVISIONING_STEPS.map(s => ({ ...s }))
  gatewayLogs.value = []
  connectionId.value = null
  isStopping.value = false
  establishedStatus.value = 'pending'
  latestLog.value = ''
}

function applyProvisioningStage(stage: string, message: string) {
  const idx = STAGE_TO_INDEX[stage] ?? -1
  if (stage === 'error') {
    const active = provisioningSteps.value.findIndex(s => s.status === 'active')
    const target = active >= 0 ? active : provisioningSteps.value.length - 1
    provisioningSteps.value = provisioningSteps.value.map((s, i) =>
      i === target ? { ...s, status: 'error', detail: message } : s,
    )
    return
  }
  if (idx < 0) return
  provisioningSteps.value = provisioningSteps.value.map((s, i) => {
    if (i < idx) return { ...s, status: 'done', detail: '' }
    if (i === idx) return { ...s, status: 'active', detail: message }
    return { ...s, status: 'pending', detail: '' }
  })
}

function cleanupListener() {
  if (!props.userId || !connectionId.value || !$echo) return
  $echo.private(`ib-connection.${props.userId}.${connectionId.value}`)
    .stopListening('.ib-provisioning-status')
    .stopListening('.ib-gateway-log')
    .stopListening('.ib-user-accounts')
}

function setupWebSocketListener() {
  if (!props.userId || !connectionId.value || !$echo) return

  $echo.private(`ib-connection.${props.userId}.${connectionId.value}`)
    .listen('.ib-provisioning-status', (event: object) => {
      applyProvisioningStage(event.stage || '', event.message || '')
    })
    .listen('.ib-gateway-log', (event: object) => {
      if (STAGE_TO_INDEX.running > (provisioningSteps.value.findIndex(s => s.status === 'active'))) {
        applyProvisioningStage('running', 'Starting up, this may take a moment...')
      }
      const entry: GatewayLogEntry = {
        level: event.level || 'INFO',
        message: event.message || '',
        time: new Date().toLocaleTimeString('en-US', { hour12: false }),
      }
      if (gatewayLogs.value.length >= 200) gatewayLogs.value.shift()
      gatewayLogs.value.push(entry)
      latestLog.value = entry.message
    })
    .listen('.connection-status', () => {
      provisioningSteps.value = provisioningSteps.value.map(s => ({ ...s, status: 'done', detail: '' }))
    })
    .listen('.ib-user-accounts', () => {
      cleanupListener()
      establishedStatus.value = 'done'
      setTimeout(() => {
        emit('update:open', false)
        emit('success', connectionId.value!)
      }, 2000)
    })
}

async function startConnection() {
  if (!props.formData) return

  applyProvisioningStage('requesting', 'Connecting to Interactive Brokers...')

  try {
    const { data, error } = await usePost('/ib-gateway/trading-bots/start', {
      name: props.formData.name,
      ib_username: props.formData.ib_username,
      ib_password: props.formData.ib_password,
      custodian_slug: props.formData.custodian_slug,
      is_live: props.formData.is_live,
    })

    if (error) {
      toast.add({
        title: 'Connection Failed',
        description: error.data?.message || 'Failed to connect to Interactive Broker',
        color: 'error',
      })
      emit('update:open', false)
      return
    }

    if (data?.success) {
      connectionId.value = data.data?.connection_id ?? null
      setupWebSocketListener()
    }
  }
  catch (err) {
    console.error('Connection error:', err)
    toast.add({ title: 'Error', description: 'An unexpected error occurred', color: 'error' })
    emit('update:open', false)
  }
}

async function handleStop() {
  isStopping.value = true
  try {
    await usePost('/ib-gateway/trading-bots/stop', {})
    toast.add({ title: 'Stopped', description: 'Container has been stopped.', color: 'success' })
  }
  catch (err) {
    console.error('Stop error:', err)
    toast.add({ title: 'Error', description: 'Failed to stop the container.', color: 'error' })
  }
  finally {
    isStopping.value = false
    cleanupListener()
    emit('update:open', false)
  }
}

watch(() => props.open, (isOpen) => {
  if (isOpen) {
    resetState()
    startConnection()
  }
  else {
    cleanupListener()
  }
})

watch(gatewayLogs, async () => {
  await nextTick()
  if (logContainerRef.value) {
    logContainerRef.value.scrollTop = logContainerRef.value.scrollHeight
  }
}, { deep: true })

function formatLogsAsText() {
  return gatewayLogs.value
    .map(e => `${e.time} ${e.level.padEnd(7)} ${e.message}`)
    .join('\n')
}

function copyGatewayLogs() {
  navigator.clipboard.writeText(formatLogsAsText())
  logsCopied.value = true
  setTimeout(() => {
    logsCopied.value = false
  }, 2000)
}

function saveGatewayLogs() {
  const blob = new Blob([formatLogsAsText()], { type: 'text/plain' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = `ib-gateway-logs-${new Date().toISOString().slice(0, 19).replace(/:/g, '-')}.txt`
  a.click()
  URL.revokeObjectURL(url)
}
</script>

<template>
  <UModal
    :open="open"
    :dismissible="false"
    :ui="{ content: 'max-w-2xl' }"
  >
    <template #content>
      <div class="p-8">
        <div class="space-y-6">
          <!-- ── Parent 1: Starting trading bot ── -->
          <div>
            <!-- Parent row -->
            <div class="flex items-center gap-3 mb-4">
              <div class="shrink-0 w-6 h-6 flex items-center justify-center">
                <UIcon
                  v-if="botStatus === 'done'"
                  name="i-lucide-check-circle-2"
                  class="size-6 text-green-500"
                />
                <UIcon
                  v-else-if="botStatus === 'error'"
                  name="i-lucide-x-circle"
                  class="size-6 text-red-500"
                />
                <div
                  v-else-if="botStatus === 'active'"
                  class="w-5 h-5 border-2 border-primary border-t-transparent rounded-full animate-spin"
                />
                <div
                  v-else
                  class="w-4 h-4 rounded-full border-2 border-default"
                />
              </div>
              <span
                class="text-base font-semibold"
                :class="{
                  'text-green-500': botStatus === 'done',
                  'text-red-500': botStatus === 'error',
                  'text-highlighted': botStatus === 'active',
                  'text-muted': botStatus === 'pending',
                }"
              >
                Starting trading bot
              </span>
            </div>

            <!-- Child steps -->
            <div class="ml-3 pl-6 border-l border-default space-y-4">
              <div
                v-for="(step, i) in provisioningSteps"
                :key="i"
                class="flex items-start gap-3"
              >
                <div class="shrink-0 mt-0.5 w-5 h-5 flex items-center justify-center">
                  <UIcon
                    v-if="step.status === 'done'"
                    name="i-lucide-check-circle-2"
                    class="size-5 text-green-500"
                  />
                  <UIcon
                    v-else-if="step.status === 'error'"
                    name="i-lucide-x-circle"
                    class="size-5 text-red-500"
                  />
                  <div
                    v-else-if="step.status === 'active'"
                    class="w-4 h-4 border-2 border-primary border-t-transparent rounded-full animate-spin"
                  />
                  <div
                    v-else
                    class="w-3 h-3 rounded-full border-2 border-default"
                  />
                </div>
                <div class="flex-1 min-w-0">
                  <p
                    class="text-sm font-medium leading-snug"
                    :class="{
                      'text-green-500': step.status === 'done',
                      'text-red-500': step.status === 'error',
                      'text-highlighted': step.status === 'active',
                      'text-muted': step.status === 'pending',
                    }"
                  >
                    {{ step.label }}
                  </p>
                  <!-- Cycling log line shown below IB Gateway launching (index 2) -->
                  <p
                    v-if="i === 2 && latestLog"
                    class="text-xs text-muted mt-0.5 font-mono truncate"
                  >
                    {{ latestLog }}
                  </p>
                  <p
                    v-else-if="step.status === 'active' && step.detail"
                    class="text-xs text-muted mt-0.5 truncate"
                  >
                    {{ step.detail }}
                  </p>
                  <p
                    v-else-if="step.status === 'error' && step.detail"
                    class="text-xs text-red-400 mt-0.5"
                  >
                    {{ step.detail }}
                  </p>
                </div>
              </div>
            </div>
          </div>

          <!-- ── Parent 2: Connection Established ── -->
          <div class="flex items-center gap-3">
            <div class="shrink-0 w-6 h-6 flex items-center justify-center">
              <UIcon
                v-if="establishedStatus === 'done'"
                name="i-lucide-check-circle-2"
                class="size-6 text-green-500"
              />
              <div
                v-else
                class="w-4 h-4 rounded-full border-2 border-default"
              />
            </div>
            <span
              class="text-base font-semibold"
              :class="{
                'text-green-500': establishedStatus === 'done',
                'text-muted': establishedStatus === 'pending',
              }"
            >
              Connection Established
            </span>
          </div>
        </div>

        <!-- Live Gateway Logs -->
        <div
          v-if="gatewayLogs.length > 0"
          class="mt-6"
        >
          <div class="bg-gray-950 border border-gray-800 rounded-xl overflow-hidden shadow-xl">
            <div class="flex items-center gap-2 px-4 py-3 bg-gray-900 border-b border-gray-800">
              <span class="w-3 h-3 rounded-full bg-red-500" />
              <span class="w-3 h-3 rounded-full bg-yellow-500" />
              <span class="w-3 h-3 rounded-full bg-green-500" />
              <span class="ml-3 text-xs text-gray-500 font-mono">IB Gateway — live output</span>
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
              ref="logContainerRef"
              class="p-4 h-48 overflow-y-auto font-mono text-xs space-y-1 scroll-smooth"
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

        <!-- Stop Button -->
        <div class="flex justify-center mt-8">
          <UButton
            v-if="establishedStatus === 'pending'"
            color="error"
            variant="outline"
            :loading="isStopping"
            :disabled="isStopping"
            @click="handleStop"
          >
            <UIcon
              v-if="!isStopping"
              name="i-lucide-power"
              class="size-4 mr-1.5"
            />
            Stop & Cancel
          </UButton>
          <p
            v-else
            class="text-sm text-muted"
          >
            Redirecting you now...
          </p>
        </div>
      </div>
    </template>
  </UModal>
</template>
