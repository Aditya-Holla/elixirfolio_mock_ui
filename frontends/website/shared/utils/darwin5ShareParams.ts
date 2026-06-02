import qs from 'qs'

export function buildDarwin5ShareQuery(
  state: Darwin5State | null | undefined,
  indicators: Darwin5Indicator[],
  optimization_id?: string,
  engine: number | string = 5,
): string {
  const players = (state?.players ?? [])
    .filter(p => !!p.id && !p.isExcluded)
    .map(p => `${p.id},${p.min},${p.max},${p.type}`)
    .join('|')

  const _indicators = indicators
    .map(i => `${i.id},${i.type}`)
    .join('|')

  return qs.stringify({
    ...state?.configuration,
    engine,
    risk_levels: state?.configuration?.risk_levels?.toString(),
    players,
    optimization_id,
    indicators: _indicators,
  })
}
