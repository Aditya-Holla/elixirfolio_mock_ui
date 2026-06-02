<template>
  <UFormField
    :label="label"
    :name="fieldKey"
    :orientation="orientation"
    :ui="{ root: 'items-center' }"
  >
    <USwitch
      v-show="!processing"
      v-bind="$attrs"
      :loading="processing"
      @update:model-value="onChange"
    />
  </UFormField>
</template>

<script setup lang="ts">
const props = defineProps<{
  label?: string
  fieldKey?: string
  containerClasses?: string
  required?: boolean
  url?: string
  orientation?: 'vertical' | 'horizontal'
}>()

const toast = useToast()
const processing = ref(false)

const onChange = async (value: boolean) => {
  if (!props.url) {
    processing.value = false
    return
  }

  processing.value = true

  const { error } = await usePatch(props.url, { enable: value })

  processing.value = false

  if (error) {
    toast.add({ title: 'Failed to update settings', color: 'error' })
    return
  }

  toast.add({ title: 'Settings updated', color: 'success' })
}
</script>
