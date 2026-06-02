export default function (configuration: object = {}, loadQueryParameter: boolean = false): object {
  const route = useRoute()
  const query = route.query

  const queryParameter = (key: string, dataType: StringConstructor | BooleanConstructor | NumberConstructor | ArrayConstructor, defaultValue: string | number | boolean | string[] | null) => {
    const parameter = query[key]

    if ([null, undefined, ''].includes(parameter)) {
      return defaultValue
    }
    if (dataType == Boolean) {
      return parameter === 'true'
    }
    if (dataType == Number) {
      return Number(parameter)
    }
    if (dataType == Array) {
      return String(parameter).split(',')
    }
    return parameter
  }

  const set = (key: string, dataType: StringConstructor | BooleanConstructor | NumberConstructor | ArrayConstructor, defaultValue: string | number | boolean | string[] | null = null) => {
    if (configuration[key] != null) {
      return configuration[key]
    }

    if (!loadQueryParameter) {
      return defaultValue
    }

    return queryParameter(key, dataType, defaultValue)
  }

  return {
    risk_levels: set('risk_levels', Array, [
      'conservative',
      'moderate',
      'growth',
      'aggressive',
    ]),
    start_date: set('start_date', String, '2005-01-01'),
    optimization_type: set('optimization_type', String, 'MRPO'),
    benchmark: set('benchmark', String, 'SPY'),
    sampling_frequency: set('sampling_frequency', String, 'M'),
    rebalancing_frequency: set('rebalancing_frequency', String, 'M'),
    leverage: set('leverage', Number, 1),
    max_number_of_players: set('max_number_of_players', Number, 10),
    target_player_volatility: set('target_player_volatility', Number, null),
    target_portfolio_volatility: set('target_portfolio_volatility', Number, null),
    lookback_periods: set('lookback_periods', Number, null),
    volatility_control_setting: set('volatility_control_setting', Number, null),
    seasonality_risk_control: set('seasonality_risk_control', Number, null),
    trend_risk_control_setting: set('trend_risk_control_setting', Number, null),
    risk_control_periods: set('risk_control_periods', Number, null),
    lifetime_risk_control: set('lifetime_risk_control', Number, null),
    return_risk_trade_off: set('return_risk_trade_off', Number, null),
    seasonal_pattern: set('seasonal_pattern', String, null),
    risk_pattern_map: set('risk_pattern_map', String, null),
    reporting_frequency: set('reporting_frequency', String, null),

    risk_free_rate: set('risk_free_rate', Number, 0.01),
    leverage_cost: set('leverage_cost', Number, 0.05),
    slippage: set('slippage', Number, null),
    chaos_type: set('chaos_type', String, 'unsystematic'),
    chaos_monkey_percentage: set('chaos_monkey_percentage', Number, null),
  }
}
