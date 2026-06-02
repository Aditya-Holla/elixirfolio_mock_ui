<script setup lang="ts">
const props = withDefaults(defineProps<{
  group: object
}>(), {})

const open = defineModel('open', { type: Boolean, required: true })
const emit = defineEmits(['close'])
const toast = useToast()

const userTable = useTemplateRef('userTableRef')

const selectedUsers = ref([])
const isLoading = ref(false)
const isSubmitDisabled = ref(true)
const columnPinning = ref({
  left: ['select', 'name'],
  right: ['actions'],
})
const options = {
  filters: {
    term: '',
  },
}

const onSubmit = async () => {
  const user_ids = selectedUsers.value.map((user: object) => user?.id)

  isLoading.value = true
  const { error } = await usePost(`/groups/${props.group?.id}/users`, { user_ids })
  isLoading.value = false

  if (error) {
    toast.add({ title: 'Error', description: 'Failed to add users.', color: 'error' })
    return
  }

  onClose(true)
}

const comparator = (row: object, selectedItem: object) => {
  return row?.original?.id == selectedItem?.id
}

const onSelectionChangeCallback = (_selectedItems: object[]) => {
  selectedUsers.value = _selectedItems

  if (isSubmitDisabled.value) {
    isSubmitDisabled.value = false
  }
}

const { rowSelection, selectedItems } = useTableSelector(userTable, comparator, onSelectionChangeCallback)

const columns: TableColumn<T>[] = [
  useSelectColumn(),
  {
    accessorKey: 'name',
    header: 'Name',
  },
  {
    accessorKey: 'email',
    header: 'Email',
  },
]

const onClose = (isSuccess: boolean = false) => {
  open.value = false
  selectedUsers.value = []
  isSubmitDisabled.value = true
  emit('close', isSuccess)
}

onMounted(() => {
  selectedItems.value = props.group?.users?.map((user: object) => {
    return { id: user?.id, name: user?.name, email: user?.email }
  }) || []
})
</script>

<template>
  <UModal
    v-model:open="open"
    title="Add Users"
    :ui="{ footer: 'justify-end' }"
    :close="{ onClick: () => onClose(false) }"
  >
    <template #body>
      <div>
        <AppTable
          :uri="`/users`"
          is-hide-filters
          :options="options"
        >
          <template #list-view="{ data, loading, status }">
            <UTable
              ref="userTableRef"
              v-model:row-selection="rowSelection"
              :column-pinning="columnPinning"
              :loading="loading"
              sticky
              :class="{ 'opacity-30': status === 'pending' }"
              :data="data"
              :columns="columns"
            />
          </template>
        </AppTable>
      </div>
    </template>

    <template #footer>
      <div class="flex gap-2">
        <UButton
          color="neutral"
          label="Cancel"
          @click="() => onClose(false)"
        />
        <UButton
          label="Confirm"
          :loading="isLoading"
          :disabled="isSubmitDisabled"
          @click="onSubmit"
        />
      </div>
    </template>
  </UModal>
</template>
