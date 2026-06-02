<template>
  <div class="flex flex-col gap-1.5 lg:flex-row lg:items-center lg:justify-between">
    <ToolTip :icon="toolTipIcon">
      <template #label>
        <label class="text-slate-700 lg:mr-4"> {{ label }} </label>
      </template>
      <div class="space-y-4">
        <slot name="toolTipMessage">
          <p v-if="toolTipMessage">
            {{ toolTipMessage }}
          </p>
        </slot>
      </div>
    </ToolTip>

    <slot name="field">
      <InputField
        v-if="fieldType === 'input-field'"
        v-bind="$attrs"
        class="w-full lg:w-48"
      />
      <SelectField
        v-if="fieldType === 'select-field'"
        v-bind="$attrs"
        class="w-full lg:w-48"
      />
    </slot>
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{
  label: string
  fieldType?: 'input-field' | 'select-field'
  toolTipMessage?: string
}>()

const toolTipIcon = computed(() => {
  if (!props.toolTipMessage && !useSlots()?.toolTipMessage) {
    return null
  }
  return 'i-lucide-info'
})
</script>
