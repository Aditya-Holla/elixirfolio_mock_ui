<script setup lang="ts">
const props = withDefaults(defineProps<{
  group: object
}>(), {})

const open = defineModel('open', { type: Boolean, required: true })
const emit = defineEmits(['refresh', 'close'])
const toast = useToast()

const DARWIN_PORTFOLIO_GROUP = 'darwin-portfolio-group'

const isLoading = ref(false)
const isSubmitDisabled = ref(true)
const selectedEntities: Ref<object[]> = ref(
  props.group?.group_entities
    ?.filter((entity: object) => entity?.entity_type === DARWIN_PORTFOLIO_GROUP)
    ?.map((entity: object) => ({ id: entity?.entity_id })) || [],
)

const onSubmit = async () => {
  const otherSelectedEntities = props.group?.group_entities
    ?.filter((entity: object) => entity?.entity_type != DARWIN_PORTFOLIO_GROUP)
    ?.map((entity: object) => (
      { entity_id: entity?.entity_id, entity_type: entity?.entity_type }
    )) || []

  const entities = selectedEntities.value.map((entity: object) => {
    const entity_id = entity?.id
    const entity_type = DARWIN_PORTFOLIO_GROUP
    return { entity_id, entity_type }
  }) || []

  isLoading.value = true
  const { error } = await usePost(`/groups/${props.group?.id}/entities`, { entities: [...otherSelectedEntities, ...entities] })
  isLoading.value = false

  if (error) {
    toast.add({ title: 'Error', description: 'Failed to add darwin portfolio group.', color: 'error' })
    return
  }

  emit('refresh')
  onClose(true)
}

const onClose = (isSuccess: boolean = false) => {
  open.value = false
  selectedEntities.value = []
  isSubmitDisabled.value = true
  emit('close', isSuccess)
}

const onSelectionChanged = () => {
  if (isSubmitDisabled.value) {
    isSubmitDisabled.value = false
  }
}
</script>

<template>
  <UModal
    v-model:open="open"
    fullscreen
    title="Add Darwin Portfolio Group"
    :ui="{ footer: 'justify-end' }"
    :close="{ onClick: () => onClose() }"
  >
    <template #body>
      <DarwinGroupSelectionList
        :key="`entities-selection-${open}`"
        v-model:entities="selectedEntities"
        @update:entities="onSelectionChanged"
      />
    </template>

    <template #footer>
      <div class="flex gap-2">
        <UButton
          color="neutral"
          label="Cancel"
          @click="() => onClose()"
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
