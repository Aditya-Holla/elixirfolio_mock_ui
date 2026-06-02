<template>
  <UFormField
    :label="label"
    :name="fieldKey"
    :class="containerClasses"
    :required="required"
    :orientation="orientation"
    :error="error"
  >
    <UInput
      v-bind="$attrs"
      v-model="model"
    />
  </UFormField>
</template>

<script setup lang="ts">
const model = defineModel<string | number | undefined>({ default: null })

defineProps<{
  label?: string
  fieldKey?: string
  containerClasses?: string
  required?: boolean
  orientation?: 'vertical' | 'horizontal'
  error?: string
}>()
</script>

<script lang="ts">
export default {
  inheritAttrs: false,
}
</script>
