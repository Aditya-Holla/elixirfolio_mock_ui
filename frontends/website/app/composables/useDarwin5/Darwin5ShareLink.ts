const shareLink = (
  state: Darwin5State | null | undefined,
  indicators: Darwin5Indicator[],
  optimization_id?: string,
  result_mode: boolean = false,
): string => {
  const domain = window.location.host
  const scheme = domain.endsWith('.test') ? 'http' : 'https'

  const query = buildDarwin5ShareQuery(state, indicators, optimization_id)

  return `${scheme}://${domain}/darwin-latest?${query}${result_mode ? '&result_mode=true' : ''}`
}

export default shareLink
