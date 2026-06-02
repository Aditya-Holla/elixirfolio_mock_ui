export default function (current_net_liquidation, metrics) {
  const geometricMean = (performances) => {
    let result = 1

    performances.forEach((performance) => {
      result *= 1 + performance / 100
    })

    return (result - 1) * 100
  }

  const today = computed(() => {
    if (!metrics?.yesterday_net_liquidation) {
      return
    }

    const value = parseFloat(
      (
        ((current_net_liquidation
          - parseFloat(metrics.yesterday_net_liquidation))
        / parseFloat(metrics.yesterday_net_liquidation))
      * 100
      ).toFixed(2),
    )

    return isNaN(value) ? null : value
  })

  const week_to_date = computed(() => {
    if (!metrics?.week_to_date_performance) {
      return parseFloat(geometricMean([0, today.value])?.toFixed(2))
    }

    const value = parseFloat(
      geometricMean([metrics.week_to_date_performance, today.value])?.toFixed(
        2,
      ),
    )

    return isNaN(value) ? null : value
  })

  const month_to_date = computed(() => {
    if (!metrics?.month_to_date_performance) {
      return parseFloat(geometricMean([0, today.value])?.toFixed(2))
    }

    const value = parseFloat(
      geometricMean([metrics.month_to_date_performance, today.value])?.toFixed(
        2,
      ),
    )

    return isNaN(value) ? null : value
  })

  const year_to_date = computed(() => {
    if (!metrics?.year_to_date_performance) {
      return parseFloat(geometricMean([0, today.value])?.toFixed(2))
    }

    const value = parseFloat(
      geometricMean([metrics.year_to_date_performance, today.value])?.toFixed(
        2,
      ),
    )

    return isNaN(value) ? null : value
  })

  return {
    today,
    week_to_date,
    month_to_date,
    year_to_date,
  }
}
