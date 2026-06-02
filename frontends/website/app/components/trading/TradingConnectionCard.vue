<script setup lang="ts">
import { DeleteModal } from '#components'

const props = defineProps<{
  connection: Record<string, unknown>
}>()

const emit = defineEmits<{
  edit: [id: number, newName: string, ibUsername: string]
  delete: [id: number]
}>()

const router = useRouter()
const toast = useToast()
const overlay = useOverlay()

const isInteractiveBroker = computed(() =>
  (props.connection.custodian as Record<string, unknown>)?.slug === 'interactive-broker',
)

const connectionRoute = computed(() =>
  isInteractiveBroker.value
    ? `/trading/connections/${props.connection.id}`
    : `/trading/connections/${props.connection.id}/account`,
)

// --- Edit ---
const isRenameOpen = ref(false)
const renameValue = ref('')
const ibUsernameValue = ref('')
const renameLoading = ref(false)

const openRename = () => {
  renameValue.value = props.connection.name as string
  ibUsernameValue.value = (props.connection.ib_username as string) ?? ''
  isRenameOpen.value = true
}

const submitRename = async () => {
  if (!renameValue.value.trim()) return
  renameLoading.value = true
  try {
    await usePatch(`/ib-users/${props.connection.user_id}/connections/${props.connection.id}`,
      {
        name: renameValue.value.trim(),
        ib_username: ibUsernameValue.value.trim() || undefined,
      },
    )
    emit('edit', props.connection.id as number, renameValue.value.trim(), ibUsernameValue.value.trim())
    isRenameOpen.value = false
    toast.add({ title: 'Saved', description: 'Connection updated successfully.', color: 'success' })
  }
  catch {
    toast.add({ title: 'Error', description: 'Failed to update connection.', color: 'error' })
  }
  finally {
    renameLoading.value = false
  }
}

// --- Delete ---
const deleteModal = overlay.create(DeleteModal, {
  props: { message: `Are you sure you want to delete "${props.connection.name}"? This cannot be undone.` },
})

const onDelete = async () => {
  const confirmed = await deleteModal.open()
  if (!confirmed) return
  try {
    await useDelete(`/ib-users/${props.connection.user_id}/connections/${props.connection.id}`)
    emit('delete', props.connection.id as number)
    toast.add({ title: 'Deleted', description: 'Connection deleted.', color: 'success' })
  }
  catch {
    toast.add({ title: 'Error', description: 'Failed to delete connection.', color: 'error' })
  }
}

// --- Dropdown actions ---
const dropdownItems = [
  [
    {
      label: 'Edit',
      icon: 'i-lucide-pencil',
      onSelect: openRename,
    },
    {
      label: 'Delete',
      icon: 'i-lucide-trash-2',
      class: '[&>span:first-child]:text-red-500',
      onSelect: onDelete,
    },
  ],
]
</script>

<template>
  <div class="relative group animate-fade-in">
    <div class="absolute -inset-0.5 bg-linear-to-r from-primary/20 to-green-500/20 rounded-2xl blur opacity-0 group-hover:opacity-100 transition-opacity duration-500" />
    <div class="relative bg-elevated border border-default rounded-xl p-5 transition-all duration-200 hover:border-accented hover:shadow-sm hover:scale-[1.01]">
      <div class="flex items-center gap-3">
        <div
          class="flex items-center justify-center w-10 h-10 rounded-lg bg-primary/10 transition-transform duration-300 group-hover:scale-110 cursor-pointer shrink-0"
          @click="router.push(connectionRoute)"
        >
          <UIcon
            name="i-lucide-link"
            class="size-5 text-primary"
          />
        </div>

        <div
          class="flex-1 min-w-0 cursor-pointer"
          @click="router.push(connectionRoute)"
        >
          <p class="font-medium text-highlighted truncate">
            {{ connection.name }}
          </p>
          <p class="text-xs text-dimmed">
            <span v-if="(connection.custodian as Record<string, unknown>)?.name">
              {{ (connection.custodian as Record<string, unknown>).name }}
            </span>
            <span v-else>Click to view</span>
          </p>
        </div>

        <UDropdownMenu
          :items="dropdownItems"
          :content="{ align: 'end' }"
          @click.stop
        >
          <UButton
            icon="i-lucide-ellipsis-vertical"
            color="neutral"
            variant="ghost"
            size="xs"
            class="shrink-0 opacity-0 group-hover:opacity-100 transition-opacity"
          />
        </UDropdownMenu>
      </div>
    </div>

    <!-- Edit modal -->
    <UModal
      v-model:open="isRenameOpen"
      title="Edit Connection"
      :ui="{ footer: 'justify-end' }"
    >
      <template #body>
        <div class="flex flex-col gap-3">
          <UFormField label="Connection Name">
            <UInput
              v-model="renameValue"
              placeholder="Connection name"
              autofocus
              class="w-full"
              @keyup.enter="submitRename"
            />
          </UFormField>
          <UFormField
            v-if="isInteractiveBroker"
            label="IB Username"
          >
            <UInput
              v-model="ibUsernameValue"
              placeholder="Interactive Brokers username"
              class="w-full"
              @keyup.enter="submitRename"
            />
          </UFormField>
        </div>
      </template>
      <template #footer>
        <div class="flex gap-2">
          <UButton
            color="neutral"
            label="Cancel"
            @click="isRenameOpen = false"
          />
          <UButton
            label="Save"
            icon="i-lucide-check"
            :loading="renameLoading"
            :disabled="!renameValue.trim()"
            @click="submitRename"
          />
        </div>
      </template>
    </UModal>
  </div>
</template>
