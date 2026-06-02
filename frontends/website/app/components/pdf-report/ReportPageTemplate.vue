<script setup lang="ts">
withDefaults(defineProps<{
  title?: string
  purpose?: string
  subtitle?: string
  disableToggle?: boolean
}>(), {
  disableToggle: false,
})

const includeInPdf = defineModel('includeInPdf', { type: Boolean, default: true })
</script>

<template>
  <section
    class="report-section"
    :class="{ 'print:hidden': !includeInPdf }"
  >
    <!-- Section Header -->
    <div
      class="section-header"
      :class="{ 'opacity-50': !includeInPdf }"
    >
      <div class="flex items-center justify-between">
        <h2 class="section-title">
          <slot name="title">
            {{ title }}
          </slot>
        </h2>
        <button
          v-if="!disableToggle"
          type="button"
          class="flex items-center gap-2 px-3 py-1.5 rounded-full cursor-pointer print:hidden transition-all text-xs font-medium"
          :class="includeInPdf
            ? 'bg-emerald-500/20 text-emerald-300 hover:bg-emerald-500/30'
            : 'bg-red-500/20 text-red-300 hover:bg-red-500/30'"
          @click="includeInPdf = !includeInPdf"
        >
          <UIcon
            :name="includeInPdf ? 'i-heroicons-check-circle' : 'i-heroicons-x-circle'"
            class="w-4 h-4"
          />
          {{ includeInPdf ? 'Included' : 'Excluded' }}
        </button>
      </div>
      <p class="section-subtitle">
        <slot name="subtitle">
          {{ subtitle }}
        </slot>
      </p>
    </div>

    <!-- Section Content -->
    <div
      class="section-content"
      :class="{ '!bg-gray-200 opacity-50': !includeInPdf }"
    >
      <p
        v-if="$slots.purpose || purpose"
        class="section-purpose"
      >
        <slot name="purpose">
          <strong>Purpose:</strong> {{ purpose }}
        </slot>
      </p>
      <slot name="content" />
    </div>
  </section>
</template>
