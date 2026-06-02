import qs from 'qs'

const shareLink = (
  state: object,
  indicators: object[] = [],
  optimization_id?: string,
  result_mode: boolean = false,
): string => {
  const convertPlayersToString = (players: object[]): string => {
    return players
      .filter(player => !!player.id)
      .map(
        player => `${player.id},${player.min},${player.max},${player.type}`,
      )
      .join('|')
  }

  const players = convertPlayersToString(state.players)
  const assets = convertPlayersToString(state.assets)

  const _indicators = indicators
    .map(indicator => `${indicator.id},${indicator.type}`)
    .join('|')

  let params = {
    ...state.configuration,
    engine: 4,
    players,
    assets,
    indicators: _indicators,
    optimization_id,
  }

  if (result_mode) {
    params = Object.assign(params, { result_mode })
  }

  const domain = window.location.host
  const scheme = domain.endsWith('.test') ? 'http' : 'https'

  const query = qs.stringify(params)

  return `${scheme}://${domain}/darwin-latest?${query}`
}

export default shareLink
