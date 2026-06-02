import writeXlsxFile from 'write-excel-file'
import { PeriodTypeCode } from '~/enums/PeriodTypeCode'

export default function (
  fileName: string,
  result: OptimizedResult,
  returnsUrl: string,
) {
  const { isLoggedIn } = useAuth()

  const isReportDownloading = ref(false)

  const setReturns = async (returns_url: string) => {
    let returns: OptimizerPerformance[] = []

    if (returns_url) {
      const { data } = await useGet(returns_url)
      returns = data
    }

    result.returns = returns || []
  }

  const getTableData = (dataList: object[]) => {
    const tableHeader: object[] = []
    const tableData: object[][] = []

    dataList.forEach((data, colIndex) => {
      if (colIndex === 0) {
        tableHeader.push({ value: 'Date' })
      }
      tableHeader.push({ value: data.name })

      data.performances.map(
        (performance: PerformanceObject, rowIndex: number) => {
          if (colIndex === 0) {
            tableData.push([
              { value: performance.date },
              { value: performance.performance },
            ])
            return
          }
          tableData[rowIndex][colIndex + 1] = { value: performance.performance }
        },
      )
    })

    tableData.unshift(tableHeader)
    return tableData
  }

  const getPerformanceTableData = (performances: object[], periodType: string) => {
    return getTableData(
      performances.map(
        performance =>
          new Object({
            ...performance,
            performances: performance.performances[periodType],
          }),
      ),
    )
  }

  const onDownloadFullReport = async () => {
    isReportDownloading.value = true

    if (result?.returns?.length < 1) {
      await setReturns(returnsUrl)
    }

    const dailyPerformanceTableData = getPerformanceTableData(
      result?.performances,
      PeriodTypeCode.DAILY,
    )
    const monthlyPerformanceTableData = getPerformanceTableData(
      result?.performances,
      PeriodTypeCode.MONTHLY,
    )
    const allocationTableData = getTableData(
      isLoggedIn.value ? result?.allocations : [],
    )
    const returns = getTableData(result?.returns)

    await writeXlsxFile(
      [
        monthlyPerformanceTableData,
        dailyPerformanceTableData,
        allocationTableData,
        returns,
      ],
      {
        sheets: [
          'Monthly Performance',
          'Daily Performance',
          'Allocation',
          'Returns',
        ],
        fileName: `${fileName}_report.xlsx`,
      },
    )
    isReportDownloading.value = false
  }

  const allocationReportDownloader = () => {
    const period = 12

    const slicedAllocations = computed(() =>
      result?.allocations.map((player) => {
        let allocationDataSet = player.performances

        if (allocationDataSet.length >= period) {
          allocationDataSet = allocationDataSet.slice(
            allocationDataSet.length - period,
            allocationDataSet.length,
          )
        }

        return {
          name: player.name,
          dataSet: allocationDataSet,
        }
      }),
    )

    const getDateOptions = (allocationDataSet: PerformanceObject[]) => {
      if (!allocationDataSet) {
        return []
      }

      return allocationDataSet
        .map((dataSet, index) => ({
          label: dataSet.date,
          value: index,
        }))
        .reverse()
    }

    const dateOptions = computed(() =>
      getDateOptions(slicedAllocations.value[0]?.dataSet),
    )

    const onDownloadAllocationReport = async (selectedOptionIndex: number) => {
      try {
        isReportDownloading.value = true
        let selectedDate = null

        const selectedAllocation = slicedAllocations.value.map(
          (player, index) => {
            const dataSet = player.dataSet[selectedOptionIndex]
            if (index == 0) {
              selectedDate = dataSet.date
            }

            return {
              symbol: player.name.split('-')[0],
              allocation: dataSet.performance,
            }
          },
        )

        await writeXlsxFile(selectedAllocation, {
          schema: [
            {
              column: 'Symbol',
              type: String,
              value: player => player.symbol,
            },
            {
              column: 'Allocation',
              type: Number,
              value: player => player.allocation,
            },
          ],
          fileName: `${fileName}_${selectedDate}_allocation_report.xlsx`,
        })
      }
      finally {
        isReportDownloading.value = false
      }
    }

    return { onDownloadAllocationReport, dateOptions }
  }

  return {
    onDownloadFullReport,
    isReportDownloading,
    allocationReportDownloader,
  }
}
