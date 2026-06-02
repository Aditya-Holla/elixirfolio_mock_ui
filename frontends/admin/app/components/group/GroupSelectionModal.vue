<script setup lang="ts">
const props = withDefaults(defineProps<{
  user: object
}>(), {})

const open = defineModel('open', { type: Boolean, required: true })
const emit = defineEmits(['close'])
const toast = useToast()

const selectedGroups: Ref<object[]> = ref(props.user?.groups || [])

const isLoading = ref(false)
const isSubmitDisabled = ref(true)

const onSubmit = async () => {
  const group_ids = selectedGroups.value.map((group: object) => group?.id)

  isLoading.value = true
  const { error } = await usePost(`/users/${props.user?.id}/groups`, { group_ids })
  isLoading.value = false

  if (error) {
    toast.add({ title: 'Error', description: 'Failed to add groups.', color: 'error' })
    return
  }

  onClose(true)
}

const selectionCallback = () => {
  if (isSubmitDisabled.value) {
    isSubmitDisabled.value = false
  }
}

const onClose = (isSuccess: boolean = false) => {
  open.value = false
  selectedGroups.value = []
  isSubmitDisabled.value = true
  emit('close', isSuccess)
}
</script>

<template>
  <UModal
    v-model:open="open"
    title="Add Groups"
    :close="{ onClick: () => onClose(false) }"
  >
    <template #body>
      <div>
        <GroupSelectionList
          v-model:entities="selectedGroups"
          @update:entities="selectionCallback"
        />
      </div>
    </template>

    <template #footer>
      <div class="w-full flex justify-between items-center">
        <span
          class="text-xs text-dimmed"
        >{{ selectedGroups.length }} Items Selected</span>

        <div class="space-x-4">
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
      </div>
    </template>
  </UModal>
</template>
