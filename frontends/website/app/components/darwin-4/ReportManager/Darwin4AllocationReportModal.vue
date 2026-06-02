<template>
  <VueModal
    v-bind="$attrs"
    id="allocation-date-selector"
    :button-text="{ confirm: 'Download' }"
    title="Allocation Report"
    @confirm="onConfirm"
  >
    <div class="mt-4">
      <SelectField
        v-model="selectedDate"
        :options="dateOptions"
        placeholder="Select Date"
        :field-key="dateSelectorFieldKey"
        :can-clear="false"
        class="w-40 lg:w-48"
        @change="onChange"
      />
    </div>
  </VueModal>
</template>

<script setup lang="ts">
import VueModal from '~/components/app/ui/VueModal.vue'
import SelectField from '~/components/app/form/SelectField.vue'

defineProps({
  dateOptions: {
    type: Object,
    required: true,
  },
})

const emit = defineEmits(['download'])

const selectedDate = ref(null)
const errors = ref({})
const dateSelectorFieldKey = 'dateSelector'

provide('errors', errors)

const onConfirm = (close: () => void) => {
  if (selectedDate.value == null) {
    errors.value[dateSelectorFieldKey] = ['Please select the date.']
    return
  }

  errors.value = {}

  emit('download', selectedDate.value)
  close()
}

const onChange = (_selectedDate: number) => {
  if (_selectedDate != null) {
    errors.value = {}
  }
}
</script>
