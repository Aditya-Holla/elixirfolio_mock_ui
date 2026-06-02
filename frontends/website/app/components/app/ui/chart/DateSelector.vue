<template>
  <UPopover arrow>
    <slot name="toggleButton">
      <UButton
        size="sm"
        :variant="active ? 'subtle' : 'ghost'"
        icon="i-lucide-calendar-range"
        :ui="{ base: 'min-w-10', leadingIcon: 'w-full' }"
        @click.stop="emit('toggle')"
      />
    </slot>
    <template #content="{ close }">
      <form
        class="flex flex-col p-4 gap-2"
        @submit.prevent=""
      >
        <InputField
          v-model="fromDate"
          type="date"
          label="From:"
        />

        <InputField
          v-model="toDate"
          type="date"
          label="To:"
        />
        <UButton
          :disabled="!toDate && !fromDate"
          class="py-1 self-end"
          variant="solid"
          label="Done"
          @click="setDate(close)"
        />
      </form>
    </template>
  </UPopover>
</template>

<script setup lang="ts">
defineProps<{
  active?: boolean
}>()

const emit = defineEmits<{
  dateRange: [{ from: number | null, to: number | null }]
  toggle: []
}>()

const fromDate = ref<string>('')
const toDate = ref<string>('')

const setDate = (close: () => void) => {
  emit('dateRange', {
    from: fromDate.value ? new Date(fromDate.value).getTime() : null,
    to: toDate.value ? new Date(toDate.value).getTime() : null,
  })
  close()
}
</script>
