export default function (current_net_liquidation, performance) {
  const today = computed(() => {
    if (!performance?.previous_day_net_liquidation) {
      return
    }

    return (
      ((current_net_liquidation - performance.previous_day_net_liquidation)
        / performance.previous_day_net_liquidation)
      * 100
    ).toFixed(2)
  })

  const week_to_date = computed(() => {
    if (!performance?.previous_week_net_liquidation) {
      return
    }

    return (
      ((current_net_liquidation - performance.previous_week_net_liquidation)
        / performance.previous_week_net_liquidation)
      * 100
    ).toFixed(2)
  })

  const month_to_date = computed(() => {
    if (!performance?.previous_month_net_liquidation) {
      return
    }

    return (
      ((current_net_liquidation - performance.previous_month_net_liquidation)
        / performance.previous_month_net_liquidation)
      * 100
    ).toFixed(2)
  })

  const year_to_date = computed(() => {
    if (!performance?.previous_year_net_liquidation) {
      return
    }

    return (
      ((current_net_liquidation - performance.previous_year_net_liquidation)
        / performance.previous_year_net_liquidation)
      * 100
    ).toFixed(2)
  })

  return {
    today,
    week_to_date,
    month_to_date,
    year_to_date,
  }
}
