<template>
  <div
    v-if="filteredPerformances"
    class="overflow-x-auto"
  >
    <!--    <h2 class="text-lg font-bold">Monthly Performance Report</h2> -->

    <div
      v-if="isShowPeriodSelector"
      class="my-4 flex lg:justify-end"
    >
      <GroupFieldSelector
        v-model="selectedPeriod"
        :options="periodOptions"
        option-value="period"
        @update:model-value="onSelectPeriod"
      />
    </div>

    <table class="w-full border text-sm">
      <PerformanceTableHeader />

      <tbody>
        <tr
          v-for="(months, year) in filteredPerformances"
          :key="year"
        >
          <td class="bg-gray-100 p-2 text-center font-bold">
            {{ year }}
          </td>
          <td
            v-for="month in months"
            :key="month"
            class="relative p-2 text-center font-bold"
            :class="{
              'text-green-600': month.performance > 0,
              'text-red-500': month.performance < 0,
              'bg-gray-100': month.month === 'Annual',
              'bg-slate-100/80': month.date && month.date < trackingStarted?.date,
            }"
          >
            <span
              v-if="month.date && month.date === trackingStarted?.date"
              class="absolute top-0 left-0 mt-1 ml-3 inline-flex h-1 w-1 rounded-full bg-blue-500"
            />

            <span v-if="month.performance || month.performance === 0">
              {{ month.performance.toFixed(2) }}%
            </span>
            <span v-else>-</span>
          </td>
        </tr>
        <tr v-if="filteredPerformances.length === 0">
          <td
            colspan="14"
            class="py-4 text-center"
          >
            No logs recorded yet.
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup lang="ts">
import PerformanceTableHeader from '~/components/performance-table/PerformanceTableHeader.vue'

const props = defineProps({
  url: {
    type: String,
    default: null,
  },
  params: {
    type: Object,
    default: () => { },
  },
  performances: {
    type: Object,
    default: () => { },
  },
  isShowPeriodSelector: {
    type: Boolean,
    default: true,
  },
  defaultPeriod: {
    type: [Number, null],
    default: null,
  },
})

interface periodOption {
  label: string
  period: number | null
}

const emit = defineEmits(['periodChanged'])

const _performances = ref(props.performances)

watch(
  () => props.performances,
  (newValue, _oldValue) => {
    _performances.value = newValue
  },
  {},
)

const periodOptions: periodOption[] = [
  { label: '1Y', period: 1 },
  { label: '2Y', period: 2 },
  { label: '3Y', period: 3 },
  { label: '5Y', period: 5 },
  { label: 'MAX', period: null },
]

const selectedPeriod = ref(props.defaultPeriod)

const onSelectPeriod = (period: number) => {
  emit('periodChanged', period)
}

const filteredPerformances = computed(() => {
  if (selectedPeriod.value == null) {
    return _performances.value
  }

  const years = Object.keys(_performances.value)

  if (years.length < selectedPeriod.value) {
    return _performances.value
  }

  return Object.keys(_performances.value)
    .slice(years.length - selectedPeriod.value, years.length)
    .reduce((result, key) => {
      result[key] = _performances.value[key]

      return result
    }, {})
})

const trackingStarted = computed(() => {
  const years = Object.keys(filteredPerformances.value)

  let foundMonth = null

  years.forEach((year) => {
    if (foundMonth) {
      return
    }

    foundMonth = filteredPerformances.value[year].find(
      month => 'is_back_tested' in month && !month.is_back_tested,
    )
  })

  return foundMonth
})

if (props.url) {
  const { data } = useGet(props.url, {
    params: props.params,
  })
  _performances.value = data
}
</script>
