<template>
  <div>
    <span class="flex justify-end text-xs">Updated daily at 9 PM EST</span>
    <PerformanceTable
      class="mt-4"
      :performances="monthlyReturns"
      :is-show-period-selector="true"
    />
    <div
      v-if="pending"
      class="flex justify-center"
    >
      <UIcon
        name="i-lucide-loader-circle"
        class="animate-spin text-3xl text-blue-500"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import PerformanceTable from '~/components/performance-table/PerformanceTable.vue'

interface MonthlyPerformancePoint {
  date: string
  performance?: number | string
  monthly_return?: number | string
  monthly_performance?: number | string
  return?: number | string
  cumulative_performance?: number | string
  cumulative_return?: number | string
}

const props = defineProps<{
  symbol: string
}>()

const runtimeConfig = useRuntimeConfig()

const MTE_BASE_URL = runtimeConfig.public.MTE_BASE_URL

const { data: monthlyPerformances, pending } = useResource(
  `${MTE_BASE_URL}/tickers/${props.symbol}/performances`,
  {
    params: {
      period: 'monthly',
    },
  },
)

const returnTemplate = Array.from({ length: 12 }, (_, i) => ({ month: i + 1, year: '', performance: null }))

const parseNumber = (value: unknown): number | null => {
  const parsed = Number(value)
  return Number.isFinite(parsed) ? parsed : null
}

const deriveMonthlyPerformance = (
  current: MonthlyPerformancePoint,
  previous: MonthlyPerformancePoint | null,
): number | null => {
  const directMonthly = parseNumber(current.monthly_return)
    ?? parseNumber(current.monthly_performance)
    ?? parseNumber(current.return)

  if (directMonthly !== null) {
    return directMonthly
  }

  const cumulative = parseNumber(current.cumulative_performance)
    ?? parseNumber(current.cumulative_return)

  if (cumulative !== null) {
    const previousCumulative = parseNumber(previous?.cumulative_performance)
      ?? parseNumber(previous?.cumulative_return)

    if (previousCumulative === null) {
      return cumulative
    }

    return ((1 + (cumulative / 100)) / (1 + (previousCumulative / 100)) - 1) * 100
  }

  return parseNumber(current.performance)
}

const calculateAnnualReturns = (data: Record<number, Array<{ performance: number | null }>>, year: number) => {
  const annualPerformance = data[year]
    .reduce((accumulator: number, currentValue: { performance: number | null }) => {
      if (currentValue.performance === null) {
        return accumulator
      }

      return accumulator * (1 + (currentValue.performance / 100))
    }, 1)

  return {
    month: 'Annual',
    year,
    performance: (annualPerformance - 1) * 100,
  }
}

const monthlyReturns = computed(() => {
  const rows: Record<number, Array<{ month: number | string, year: number | string, performance: number | null }>> = {}
  const sortedPerformances = [...(monthlyPerformances.value || [])]
    .sort((a: MonthlyPerformancePoint, b: MonthlyPerformancePoint) => a.date.localeCompare(b.date))

  let previousYear = 0

  sortedPerformances.forEach((monthlyPerformance: MonthlyPerformancePoint, index: number) => {
    const [yearRaw, monthRaw] = String(monthlyPerformance.date || '').split('-')
    const year = Number(yearRaw)
    const month = Number(monthRaw)

    if (!year || !month) {
      return
    }

    if (year !== previousYear) {
      if (previousYear !== 0) {
        rows[previousYear].push(calculateAnnualReturns(rows, previousYear))
      }
      rows[year] = structuredClone(returnTemplate)
      previousYear = year
    }

    const performance = deriveMonthlyPerformance(monthlyPerformance, sortedPerformances[index - 1] || null)

    rows[year][month - 1] = {
      month,
      year,
      performance,
    }

    if (index === sortedPerformances.length - 1) {
      rows[year].push(calculateAnnualReturns(rows, year))
    }
  })

  return rows
})
</script>
