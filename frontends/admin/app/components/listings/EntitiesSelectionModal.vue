<script setup lang="ts">
const props = withDefaults(defineProps<{
  group: object
}>(), {})

const open = defineModel('open', { type: Boolean, required: true })
const emit = defineEmits(['refresh', 'close'])
const toast = useToast()

const { data: listings } = useResourceCollection(`/vendors/2/listings`)

const selectedListing = ref(null)
const isLoading = ref(false)
const isSubmitDisabled = ref(true)
const selectedEntities = ref(props.group?.group_entities?.map((entity: object) =>
  ({ entity_type: entity?.entity_type, entity: { id: entity?.entity_id } }),
) || [])

const listingOptions = computed(() => {
  return listings.value?.data?.map((listing: object) => ({
    label: listing?.name,
    value: listing?.id,
  }))
})

const onSubmit = async () => {
  const entities = selectedEntities.value.map((entity: object) => {
    const entity_id = entity?.entity?.id
    const entity_type = entity?.entity_type
    return { entity_id, entity_type }
  })

  isLoading.value = true
  const { error } = await usePost(`/groups/${props.group?.id}/entities`, { entities })
  isLoading.value = false

  if (error) {
    toast.add({ title: 'Error', description: 'Failed to add entities.', color: 'error' })
    return
  }

  emit('refresh')
  onClose(true)
}

const onClose = (isSuccess: boolean = false) => {
  open.value = false
  selectedListing.value = null
  selectedEntities.value = []
  isSubmitDisabled.value = true
  emit('close', isSuccess)
}

const onSelectionChanged = () => {
  if (isSubmitDisabled.value) {
    isSubmitDisabled.value = false
  }
}

const comparator = (row: object, selectedItem: object): boolean => {
  const entityType = row?.original?.entity_type
  const entityId = row?.original?.entity?.id

  return entityId == selectedItem?.entity?.id && entityType == selectedItem?.entity_type
}
</script>

<template>
  <UModal
    v-model:open="open"
    title="Add Entities"
    fullscreen
    :ui="{ footer: 'justify-end' }"
    :close="{ onClick: () => onClose(false) }"
  >
    <template #body>
      <div>
        <UFormField
          label="Listings"
          name="listings"
        >
          <USelectMenu
            v-model="selectedListing"
            :search-input="{
              placeholder: 'Filter...',
              icon: 'i-lucide-search',
            }"
            :items="listingOptions"
            class="min-w-1/3"
          />
        </UFormField>

        <USeparator
          v-if="selectedListing?.value"
          class="my-8"
        />

        <EntitiesSelectionList
          v-if="selectedListing?.value"
          :key="`entities-selection-${selectedListing?.value}`"
          v-model:entities="selectedEntities"
          :listing-id="selectedListing?.value"
          :comparator="comparator"
          @update:entities="onSelectionChanged"
        />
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
