<template>
  <UFormField :label="label">
    <UFieldGroup
      orientation="horizontal"
      :ui="{ base: 'divide-x border rounded-lg inline-flex' }"
    >
      <UButton
        v-for="option in options"
        :key="option[optionValue]"
        :variant="modelValue === option[optionValue] ? 'subtle' : 'ghost'"
        size="sm"
        :disabled="disabled"
        :ui="{ base: 'min-w-10', label: 'w-full' }"
        :label="String(option[optionLabel])"
        @click="onSelect(option)"
      />
      <slot />
    </UFieldGroup>
  </UFormField>
</template>

<script setup lang="ts">
const props = withDefaults(defineProps<{
  options: Record<string, string | number | null>[]
  optionLabel?: string
  optionValue?: string
  label?: string
  disabled?: boolean
}>(), {
  optionLabel: 'label',
  optionValue: 'value',
})

const modelValue = defineModel<string | number | null>()

const onSelect = (option: Record<string, string | number | null>) =>
  (modelValue.value = option[props.optionValue])
</script>
