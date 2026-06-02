<template>
  <div>
    <form
      v-show="showConsole"
      class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm"
      @submit.prevent=""
    >
      <div class="h-0.5 bg-linear-to-r from-blue-500 to-indigo-400" />
      <div class="flex flex-col gap-4 px-5 py-4 lg:flex-row lg:flex-wrap lg:items-end print:flex-row print:gap-6">
        <slot name="params" />
        <div class="flex items-center gap-3 border-t border-gray-100 pt-3 print:hidden lg:ml-auto lg:border-l lg:border-t-0 lg:border-gray-200 lg:pl-5 lg:pt-0">
          <slot name="actions" />
          <UButton
            :loading="loading"
            class="min-w-28"
            size="sm"
            color="primary"
            icon="i-lucide-bar-chart-2"
            :ui="{ base: 'justify-center' }"
            :label="loading ? analyzingLabel : analyzeLabel"
            @click.stop="emit('analyze')"
          />
          <ToolTip
            v-if="$slots.tooltip"
            class="text-base text-gray-400 hover:text-gray-600"
          >
            <slot name="tooltip" />
          </ToolTip>
        </div>
      </div>
    </form>

    <div
      v-if="showResult"
      class="mt-6"
    >
      <slot name="chart" />
    </div>
    <div
      v-else
      class="flex flex-col items-center justify-center gap-3 py-24 text-center"
    >
      <UIcon
        v-if="loading"
        name="i-lucide-loader-circle"
        class="animate-spin text-4xl text-blue-500"
      />
      <template v-else>
        <slot name="empty">
          <UIcon
            name="i-lucide-chart-no-axes-combined"
            class="text-4xl text-gray-300"
          />
          <p class="text-sm text-gray-400">
            Select parameters and click <strong class="text-gray-600">{{ analyzeLabel }}</strong> to view results.
          </p>
        </slot>
      </template>
    </div>
  </div>
</template>

<script setup lang="ts">
withDefaults(defineProps<{
  loading?: boolean
  showResult?: boolean
  showConsole?: boolean
  analyzeLabel?: string
  analyzingLabel?: string
}>(), {
  showConsole: true,
  analyzeLabel: 'Analyze',
  analyzingLabel: 'Analyzing',
})

const emit = defineEmits<{
  analyze: []
}>()
</script>
