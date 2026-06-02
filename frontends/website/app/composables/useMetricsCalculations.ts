interface PerformanceObject {
  performance: number
  date: string
}

interface MetricsObject extends PerformanceObject {
  performance: number
  date: string
  revenue: number
  drawdown: number
}

interface ChartCoordinateObject {
  x: number | string
  y: number
}

export default function (performances: PerformanceObject[], periodType: Ref<string>) {
  const metricsData: Ref<MetricsObject[]> = ref([])
  const performanceChartData: Ref<ChartCoordinateObject[]> = ref([])
  const drawdownChartData: Ref<ChartCoordinateObject[]> = ref([])

  const setRevenue = (currentDayPerformance: number, previousDayRevenue: number): number => {
    return previousDayRevenue * (1 + currentDayPerformance / 100)
  }

  const setDrawdown = (currentDayRevenue: number, allDayRevenue: number[]): number => {
    return (
      (Math.max(...allDayRevenue) - currentDayRevenue)
      / Math.max(...allDayRevenue)
    )
  }

  let currentDayRevenue = null
  let previousDayRevenue = 1
  let drawdown = null
  const allDayRevenue: number[] = []
  const allDayDrawdown: number[] = []
  const allDayPerformance: number[] = []

  metricsData.value = performances.map((performance, _index) => {
    currentDayRevenue = setRevenue(performance.performance, previousDayRevenue)

    performanceChartData.value.push({
      x: performance.date,
      y: currentDayRevenue,
    })

    allDayRevenue.push(currentDayRevenue)
    previousDayRevenue = currentDayRevenue
    drawdown = setDrawdown(currentDayRevenue, allDayRevenue)
    allDayDrawdown.push(drawdown)
    allDayPerformance.push(performance.performance)

    drawdownChartData.value.push({
      x: performance.date,
      y: drawdown * 100 * -1,
    })

    return {
      date: performance.date,
      performance: performance.performance,
      revenue: currentDayRevenue,
      drawdown,
    }
  })

  const lastPerformance = metricsData.value[metricsData.value.length - 1]

  let period = 12
  let noOfYears = metricsData.value.length / period

  if (periodType.value === 'daily') {
    const noOfDays
      = (new Date(lastPerformance.date).getTime()
        - new Date(metricsData.value[0].date).getTime())
      / (1000 * 3600 * 24)

    period = 365

    noOfYears = noOfDays / period
  }

  if (periodType.value === 'weekly') {
    const noOfDays
      = (new Date(lastPerformance.date).getTime()
        - new Date(metricsData.value[0].date).getTime())
      / (1000 * 3600 * 24 * 7)

    period = 52

    noOfYears = noOfDays / period
  }

  const cagr = (Math.pow(lastPerformance.revenue, 1 / noOfYears) - 1) * 100

  const calculateStandardDeviation = (data: number[], usePopulation: boolean = false) => {
    const mean = data.reduce((result, value) => result + value, 0) / data.length
    return Math.sqrt(
      data
        .reduce((result, value) => result.concat((value - mean) ** 2), [])
        .reduce((result, value) => result + value, 0)
        / (data.length - (usePopulation ? 0 : 1)),
    )
  }

  const standardDeviation
    = calculateStandardDeviation(allDayPerformance, true) * Math.sqrt(period)

  const peakDrawDown = Math.max(...allDayDrawdown) * 100

  const sharpeRatio = cagr / standardDeviation

  const marRatio = cagr / peakDrawDown

  return {
    metricsData,
    performanceChartData,
    drawdownChartData,
    cagr,
    standardDeviation,
    peakDrawDown,
    sharpeRatio,
    marRatio,
  }
}
