<template>
  <div>
    <AuthenticationOverlay
      message="Please login to view allocations"
      :bypass="bypassRestriction"
      @logged-in="$emit('refresh')"
    >
      <RestrictedContentOverlay
        :is-restricted="!isAllocationAccessible"
      >
        <Chart
          id="allocation_chart"
          v-bind="$attrs"
          :entities="allocations"
          chart-type="bar"
          allow-filter
          stacked
          fill
          :plug-ins="{
            tooltip: {
              filter: function (tooltipItem) {
                if (tooltipItem.raw.y === 0) {
                  return false
                }
                else {
                  return true
                }
              },
              callbacks: {
                label: function (tooltipItem) {
                  return `${tooltipItem.dataset.label}: ${Number(
                    tooltipItem.raw.y,
                  ).toFixed(1)}`
                },
              },
            },
            ...props.plugIns,
          }"
        >
          <template #additional>
            <slot name="additional" />
          </template>
        </Chart>
        <template #message>
          <p>
            Please contact us at <strong>tellmemore@mystockdna.com</strong> to access the allocations.
          </p>
        </template>
      </RestrictedContentOverlay>
    </AuthenticationOverlay>
  </div>
</template>

<script setup lang="ts">
import Chart from '~/components/chart/Chart.vue'

const props = defineProps({
  allocations: {
    type: Array,
    required: true,
  },
  bypassRestriction: {
    type: Boolean,
    default: false,
  },
  plugIns: {
    type: Object,
    default: () => {},
  },
  isAllocationAccessible: {
    type: Boolean,
    default: true,
  },
})

definePageMeta({
  inheritAttrs: false,
})

defineEmits(['refresh'])
</script>
