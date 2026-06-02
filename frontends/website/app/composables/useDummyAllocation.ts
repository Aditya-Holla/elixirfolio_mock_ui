export default function (
  numberOfTicker: number,
  startDate: Date,
  endDate: Date,
  interval: number = 1,
) {
  const dateRangeGenerator = (startDate: Date, endDate: Date, interval = 1) => {
    const dateRange = []
    const currentDate = new Date(startDate)

    while (currentDate <= endDate) {
      dateRange.push(
        `${currentDate.getFullYear()}-${
          currentDate.getMonth() + 1
        }-${currentDate.getDate()}`,
      )
      currentDate.setDate(currentDate.getDate() + interval)
    }

    return dateRange
  }

  const generatorAllocationTemplate = (numberOfTicker: number) => {
    const allocationTemplate = []

    for (let index = 0; index < numberOfTicker; index++) {
      allocationTemplate.push({
        name: Math.random().toString(36).substring(2, 5).toUpperCase(),
        performances: [],
      })
    }

    return allocationTemplate
  }

  const getAllocations = () => {
    const dateRange = dateRangeGenerator(startDate, endDate, interval)

    const allocations = generatorAllocationTemplate(numberOfTicker)

    dateRange.forEach((date) => {
      let allocation = 100

      allocations.forEach((player, index) => {
        const max = index == 0 ? allocation / 2 : allocation
        const performance = Math.random() * max
        allocation = allocation - performance

        allocations[index].performances.push({
          date,
          performance,
        })
      })
    })

    return allocations
  }

  return { getAllocations }
}
