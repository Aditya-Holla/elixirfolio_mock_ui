<script setup lang="ts">
withDefaults(defineProps<{
  entity: object

}>(), {})

const open = defineModel('open', { type: Boolean, required: true })
const emit = defineEmits(['done', 'close'])

const onClose = (isSuccess: boolean = false) => {
  open.value = false
  emit('close', isSuccess)
}
provide('configuration', ref({ exchange: 'usa' }))
</script>

<template>
  <UModal
    v-model:open="open"
    description="View details and performance"
    :ui="{ footer: 'justify-end', content: 'lg:min-w-9/12 h-11/12', overlay: 'bg-black/75' }"
    :close="{ onClick: () => onClose(false) }"
  >
    <template #title>
      <div class="flex space-x-4 items-center">
        <UIcon
          name="i-lucide-chart-line"
          class="text-secondary-500 size-10"
        />

        <h3 class="text-2xl font-bold">
          {{ entity?.name }}
        </h3>
      </div>
    </template>
    <template #body>
      <PartnerPortfolio
        :portfolio-id="entity?.entity_id"
        :index-page-link="{}"
        :entity-type="entity?.entity_type"
        :account-type="entity?.entity_type"
        disable-breadcrumb-links
        disable-title
        :disable-positions="entity?.entity_type === 'signal-account'"
      />
    </template>
  </UModal>
</template>
