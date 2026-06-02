<template>
  <VueModal
    v-bind="$attrs"
    :button-text="{ confirm: 'Apply' }"
    title="Apply Filters"
    @confirm="onFilter"
  >
    <div>
      <strong class="text-xs">CAGR</strong>
      <div
        class="flex flex-col space-y-4 lg:flex-row lg:space-y-0 lg:space-x-8"
      >
        <InputField
          v-model="filters.cagr_range.min"
          type="number"
          class="text-xs"
          placeholder="Min"
        />
        <InputField
          v-model="filters.cagr_range.max"
          type="number"
          class="text-xs"
          placeholder="Max"
        />
      </div>
    </div>

    <div class="mt-4">
      <strong class="text-xs">Std. Deviation</strong>
      <div
        class="flex flex-col space-y-4 lg:flex-row lg:space-y-0 lg:space-x-8"
      >
        <InputField
          v-model="filters.standard_deviation_range.min"
          type="number"
          class="text-xs"
          placeholder="Min"
        />
        <InputField
          v-model="filters.standard_deviation_range.max"
          type="number"
          class="text-xs"
          placeholder="Max"
        />
      </div>
    </div>

    <div class="mt-4">
      <strong class="text-xs">Draw-down</strong>
      <div
        class="flex flex-col space-y-4 lg:flex-row lg:space-y-0 lg:space-x-8"
      >
        <InputField
          v-model="filters.max_draw_down_range.min"
          type="number"
          class="text-xs"
          placeholder="Min"
        />
        <InputField
          v-model="filters.max_draw_down_range.max"
          type="number"
          class="text-xs"
          placeholder="Max"
        />
      </div>
    </div>

    <div class="mt-4">
      <strong class="text-xs">Sharpe Ratio</strong>
      <div
        class="flex flex-col space-y-4 lg:flex-row lg:space-y-0 lg:space-x-8"
      >
        <InputField
          v-model="filters.sharpe_ratio_range.min"
          type="number"
          class="text-xs"
          placeholder="Min"
        />
        <InputField
          v-model="filters.sharpe_ratio_range.max"
          type="number"
          class="text-xs"
          placeholder="Max"
        />
      </div>
    </div>

    <div class="mt-4">
      <strong class="text-xs">MAR Ratio</strong>
      <div
        class="flex flex-col space-y-4 lg:flex-row lg:space-y-0 lg:space-x-8"
      >
        <InputField
          v-model="filters.mar_ratio_range.min"
          type="number"
          class="text-xs"
          placeholder="Min"
        />
        <InputField
          v-model="filters.mar_ratio_range.max"
          type="number"
          class="text-xs"
          placeholder="Max"
        />
      </div>
    </div>

    <div class="mt-4">
      <strong class="text-xs">RLP CAGR</strong>
      <div
        class="flex flex-col space-y-4 lg:flex-row lg:space-y-0 lg:space-x-8"
      >
        <InputField
          v-model="filters.rlp_cagr_range.min"
          type="number"
          class="text-xs"
          placeholder="Min"
        />
        <InputField
          v-model="filters.rlp_cagr_range.max"
          type="number"
          class="text-xs"
          placeholder="Max"
        />
      </div>
    </div>

    <div class="mt-4">
      <strong class="text-xs">RLP Days</strong>
      <div
        class="flex flex-col space-y-4 lg:flex-row lg:space-y-0 lg:space-x-8"
      >
        <InputField
          v-model="filters.rlp_days_range.min"
          type="number"
          class="text-xs"
          placeholder="Min"
        />
        <InputField
          v-model="filters.rlp_days_range.max"
          type="number"
          class="text-xs"
          placeholder="Max"
        />
      </div>
    </div>
  </VueModal>
</template>

<script setup lang="ts">
import InputField from '~/components/app/form/InputField.vue'
import VueModal from '~/components/app/ui/VueModal.vue'

const props = defineProps({
  filterOnLoad: {
    type: Boolean,
    default: true,
  },
})
const emit = defineEmits(['update:filters'])

const route = useRoute()
const query = route.query?.filters ? JSON.parse(route.query.filters) : null

const filters = ref({
  cagr_range: {
    min: query?.cagr_range?.min ? query.cagr_range?.min : null,
    max: query?.cagr_range?.max ? query.cagr_range?.max : null,
    label: 'CAGR',
  },
  standard_deviation_range: {
    min: query?.standard_deviation_range?.min
      ? query.standard_deviation_range?.min
      : null,
    max: query?.standard_deviation_range?.max
      ? query.standard_deviation_range?.max
      : null,
    label: 'Standard Deviation',
  },
  max_draw_down_range: {
    min: query?.max_draw_down_range?.min
      ? query.max_draw_down_range?.min
      : null,
    max: query?.max_draw_down_range?.max ? query.max_draw_down_range?.max : 30,
    label: 'Max Draw Down',
  },
  sharpe_ratio_range: {
    min: query?.sharpe_ratio_range?.min ? query.sharpe_ratio_range?.min : 1,
    max: query?.sharpe_ratio_range?.max ? query.sharpe_ratio_range?.max : null,
    label: 'Sharpe Ratio',
  },
  mar_ratio_range: {
    min: query?.mar_ratio_range?.min ? query.mar_ratio_range?.min : null,
    max: query?.mar_ratio_range?.max ? query.mar_ratio_range?.max : null,
    label: 'MAR Ratio',
  },
  rlp_cagr_range: {
    min: query?.rlp_cagr_range?.min ? query.rlp_cagr_range?.min : null,
    max: query?.rlp_cagr_range?.max ? query.rlp_cagr_range?.max : null,
    label: 'RLP CAGR',
  },
  rlp_days_range: {
    min: query?.rlp_days_range?.min ? query.rlp_days_range?.min : null,
    max: query?.rlp_days_range?.max ? query.rlp_days_range?.max : null,
    label: 'RLP Days',
  },
})

const onFilter = () => {
  emit('update:filters', filters.value)
}

if (props.filterOnLoad) {
  onFilter()
}
</script>
