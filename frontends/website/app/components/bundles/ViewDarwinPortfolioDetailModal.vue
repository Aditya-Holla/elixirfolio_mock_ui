<script setup lang="ts">
import { Darwin4Result, Darwin5Result } from '#components'

const props = withDefaults(defineProps<{
  entity: object

}>(), {})

const open = defineModel('open', { type: Boolean, required: true })
const emit = defineEmits(['done', 'close'])

const darwinResult = computed(() => ({
  ...props.entity?.darwin_result,
  optimization_id: props.entity?.optimization_id,
}))

const onClose = (isSuccess: boolean = false) => {
  open.value = false
  emit('close', isSuccess)
}

const darwinResultSection: { [key: number]: Component } = {
  4: Darwin4Result,
  5: Darwin5Result,
}

provide('configuration', ref(props.entity?.darwin_result?.darwin_state))
provide('errors', {})
</script>

<template>
  <UModal
    v-model:open="open"
    description="View details and performance"
    :ui="{ footer: 'justify-end', content: '2xl:min-w-9/12 lg:min-w-11/12 h-11/12', overlay: 'bg-black/75' }"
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
      <component
        :is="darwinResultSection[darwinResult?.engine]"
        ref="darwin-result-ref"
        :optimization-result="darwinResult"
        :warnings="darwinResult?.warnings"
      />
    </template>
  </UModal>
</template>
