<script setup lang="ts">
const props = defineProps<{
  optimizationId?: string
  configId?: number
  initialName?: string
}>()

const emit = defineEmits(['saved'])
const open = defineModel<boolean>({ required: true })

const toast = useToast()
const isSaving = ref(false)
const error = ref('')
const name = ref(props.initialName ?? '')
const mode = ref<'update' | 'new'>('update')

// Derived action from props + mode selection
const action = computed(() => {
  if (props.configId && props.optimizationId) return mode.value
  if (props.configId) return 'rename'
  return 'new'
})

const showModeSelector = computed(() => !!props.configId && !!props.optimizationId)
const showNameInput = computed(() => action.value !== 'update')

const LABELS = {
  update: { title: 'Update Configuration', confirm: 'Update' },
  rename: { title: 'Rename Configuration', confirm: 'Rename' },
  new: { title: 'Save Configuration', confirm: 'Save as New' },
} as const

const title = computed(() => LABELS[action.value].title)
const confirmLabel = computed(() => LABELS[action.value].confirm)

watch(() => props.initialName, (val) => {
  name.value = val ?? ''
})

watch(open, (isOpen) => {
  if (!isOpen) return
  mode.value = 'update'
  name.value = props.initialName ?? ''
  error.value = ''
})

const makeRequest = () => {
  if (action.value === 'update') {
    return usePatch(`/darwin-saved-configurations/${props.configId}`, {
      optimization_id: props.optimizationId,
    })
  }
  if (action.value === 'rename') {
    return usePatch(`/darwin-saved-configurations/${props.configId}`, {
      name: name.value.trim(),
    })
  }
  return usePost('/darwin-saved-configurations', {
    name: name.value.trim(),
    optimization_id: props.optimizationId,
  })
}

const onConfirm = async (close: () => void) => {
  if (showNameInput.value && name.value.trim().length < 3) {
    error.value = 'Name must be at least 3 characters.'
    return
  }

  isSaving.value = true
  error.value = ''

  const { error: apiError } = await makeRequest()

  isSaving.value = false

  if (apiError) {
    error.value = apiError?.data?.message || 'Failed to save.'
    return
  }

  toast.add({ title: 'Saved', color: 'success' })
  emit('saved')
  close()
}
</script>

<template>
  <VueModal
    v-model="open"
    :title="title"
    :button-text="{ confirm: confirmLabel }"
    :processing="isSaving"
    @confirm="onConfirm"
  >
    <div class="mt-4 space-y-4">
      <div
        v-if="showModeSelector"
        class="flex gap-2"
      >
        <UButton
          :variant="mode === 'update' ? 'solid' : 'outline'"
          color="neutral"
          label="Update existing"
          icon="i-lucide-refresh-cw"
          @click="mode = 'update'"
        />
        <UButton
          :variant="mode === 'new' ? 'solid' : 'outline'"
          color="neutral"
          label="Save as new"
          icon="i-lucide-plus"
          @click="mode = 'new'"
        />
      </div>

      <p
        v-if="!showNameInput"
        class="text-sm text-muted"
      >
        This will update the existing configuration with the latest optimization result.
      </p>

      <UFormField
        v-else
        label="Name"
        :error="error || undefined"
      >
        <UInput
          v-model="name"
          placeholder="Enter a name for this configuration"
          class="w-80"
          autofocus
          @keydown.enter="onConfirm"
        />
      </UFormField>
    </div>
  </VueModal>
</template>
