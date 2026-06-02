import { PeriodTypeCode } from '~/enums/PeriodTypeCode'

export const useChartPeriod = (
  periodOptions: MaybeRef<Array<{ label: string, period: number | null }>>,
  options: {
    defaultPeriod?: number | null
    defaultStartDate?: string | null
    onChange?: () => void
    onPeriodChange?: (period: number | null | undefined) => void
  } = {},
) => {
  const optionsList = toRef(periodOptions)

  const selectedPeriod = ref<{ label: string, period: number | null } | null>(
    optionsList.value.find(o => o.period === (options.defaultPeriod ?? null))
    ?? optionsList.value[optionsList.value.length - 1]
    ?? null,
  )
  const dateFilterSelected = ref(false)
  const selectedDateRange = ref<{ from: string | null, to: string | null }>({ from: null, to: null })

  const onSelectPeriod = (option: { label: string, period: number | null } | null) => {
    selectedPeriod.value = option
    dateFilterSelected.value = false
    options.onChange?.()
    options.onPeriodChange?.(option?.period)
  }

  const selectedPeriodLabel = computed({
    get: () => dateFilterSelected.value ? '' : (selectedPeriod.value?.label ?? ''),
    set: (label: string) => {
      const option = optionsList.value.find(o => o.label === label)
      if (option) onSelectPeriod(option)
    },
  })

  const onDateFilterSelect = () => {
    selectedPeriod.value = null
    dateFilterSelected.value = true
  }

  const onDateRangeSelect = (dateRange: { from: string | null, to: string | null }) => {
    selectedDateRange.value = dateRange
    options.onChange?.()
  }

  /**
   * Calculates the overlapping date range across multiple performance arrays.
   * startAt = latest start date (inner boundary), endAt = earliest end date.
   */
  const getDateRange = (perfArrays: PerformanceObject[][]): { startAt: number, endAt: number } => {
    const startDates: number[] = []
    const endDates: number[] = []

    for (const perf of perfArrays) {
      if (perf.length === 0) continue
      startDates.push(new Date(perf[0]!.date).getTime())
      endDates.push(new Date(perf[perf.length - 1]!.date).getTime())
    }
    return {
      startAt: startDates.length ? Math.max(...startDates) : 0,
      endAt: endDates.length ? Math.min(...endDates) : Date.now(),
    }
  }

  const indicatorFilter = (
    performance: PerformanceObject[],
    startAt: number,
    endAt: number,
    period: number | null = selectedPeriod.value?.period ?? null,
    periodType: string = PeriodTypeCode.MONTHLY,
  ): PerformanceObject[] => {
    if (dateFilterSelected.value) {
      const fromDate = selectedDateRange.value.from !== null
        ? new Date(selectedDateRange.value.from).getTime()
        : startAt
      const toDate = selectedDateRange.value.to !== null
        ? new Date(selectedDateRange.value.to).getTime()
        : endAt
      return performance.filter((item) => {
        const t = new Date(item.date).getTime()
        return t >= fromDate && t <= toDate
      })
    }

    if (period !== null) {
      const endingDate = new Date(endAt)
      let selectedPeriodDate = 0

      if (periodType === PeriodTypeCode.MONTHLY) {
        selectedPeriodDate = endingDate.setMonth(endingDate.getMonth() - period)
      }
      else if (periodType === PeriodTypeCode.DAILY) {
        selectedPeriodDate = endingDate.setDate(endingDate.getDate() - period)
      }
      else if (periodType === PeriodTypeCode.WEEKLY) {
        selectedPeriodDate = endingDate.setDate(endingDate.getDate() - 7 * period)
      }

      if (selectedPeriodDate >= startAt) {
        return performance.filter((item) => {
          const t = new Date(item.date).getTime()
          return t >= selectedPeriodDate && t <= endAt
        })
      }
    }

    const floorTimestamp = options.defaultStartDate ? new Date(options.defaultStartDate).getTime() : 0
    return performance.filter(item => new Date(item.date).getTime() >= Math.max(startAt, floorTimestamp))
  }

  return {
    selectedPeriod,
    dateFilterSelected,
    selectedDateRange,
    selectedPeriodLabel,
    onSelectPeriod,
    onDateFilterSelect,
    onDateRangeSelect,
    getDateRange,
    indicatorFilter,
  }
}
