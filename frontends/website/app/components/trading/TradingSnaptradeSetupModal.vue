<script setup lang="ts">
const props = defineProps<{
  open: boolean
  userId: number | null
  status: string
  connectionId: string
  snaptradeUserId: string
}>()

const emit = defineEmits<{ done: [connectionId: number] }>()

const { $echo } = useNuxtApp()

function setupListener() {
  if (!props.userId || !$echo) return

  $echo.private(`snaptrade-connection.${props.userId}`)
    .listen('.snaptrade-connection-ready', (event: { connection_id: number }) => {
      cleanupListener()
      emit('done', event.connection_id)
    })
}

function cleanupListener() {
  if (!props.userId || !$echo) return
  $echo.private(`snaptrade-connection.${props.userId}`)
    .stopListening('.snaptrade-connection-ready')
}

watch(() => props.open, (val) => {
  if (!val) {
    cleanupListener()
    return
  }

  setupListener()

  usePost(`/snaptrade-users/${props.userId}/connections/callback`, {
    status: props.status,
    connection_id: props.connectionId,
    snaptrade_user_id: props.snaptradeUserId,
  })
})

onUnmounted(cleanupListener)
</script>

<template>
  <UModal
    :open="open"
    :dismissible="false"
    class="sm:max-w-sm"
  >
    <template #content>
      <div class="p-8 flex flex-col items-center gap-5 text-center">
        <div class="relative">
          <div class="w-16 h-16 rounded-full bg-primary/10 flex items-center justify-center">
            <UIcon
              name="i-lucide-link"
              class="size-7 text-primary"
            />
          </div>
          <div class="absolute -inset-1 rounded-full border-2 border-(--ui-primary)/30 border-t-primary animate-spin" />
        </div>

        <div>
          <h2 class="text-base font-semibold text-highlighted">
            Setting up connection
          </h2>
          <p class="text-sm text-muted mt-1">
            Please wait while we finalize your account link…
          </p>
        </div>
      </div>
    </template>
  </UModal>
</template>
