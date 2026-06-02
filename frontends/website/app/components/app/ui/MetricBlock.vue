<template>
  <div class="rounded-sm border p-4">
    <div class="text-sm text-gray-600">
      {{ label }}
    </div>
    <div class="mt-2 text-3xl font-bold">
      <span v-if="value">
        {{ value
        }}<slot name="prefix">
          <span v-if="prefix">{{ prefix }}</span></slot>
      </span>
    </div>

    <UIcon
      v-if="icon"
      :name="icon"
    />
  </div>
</template>

<script setup lang="ts">
defineProps({
  label: {
    type: String,
    required: true,
  },
  value: {
    type: [String, Number, null],
    required: true,
  },
  prefix: {
    type: String,
    default: null,
  },
  icon: {
    type: String,
    default: null,
  },
})
</script>
