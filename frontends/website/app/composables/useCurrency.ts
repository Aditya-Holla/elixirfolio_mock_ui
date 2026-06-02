export default function () {
  return {
    currency(
      value,
      options = { currency: 'USD', format: 'en-US', maximumFractionDigits: 2 },
    ) {
      if (value === null || value === undefined) {
        return '-'
      }

      return new Intl.NumberFormat(options.format, {
        style: 'currency',
        currency: options.currency,
        maximumFractionDigits: options.maximumFractionDigits,
      }).format(unref(value))
    },
  }
}
