export default function (configuration: object = {}, loadQueryParameter: boolean = false): object {
  const route = useRoute()
  const query = route.query

  const queryParameter = (key: string, defaultValue: string | number | boolean) => {
    const parameter = query[key]
    const defaultValueDataType = defaultValue?.constructor

    if (parameter == null) {
      return defaultValue
    }
    if (defaultValueDataType == Boolean) {
      return parameter === 'true'
    }
    if (defaultValueDataType == Number) {
      return Number(parameter)
    }
    return parameter
  }

  const set = (key: string, defaultValue: string | number | boolean, _configuration: object) => {
    if (_configuration[key] != null) {
      return _configuration[key]
    }

    if (!loadQueryParameter) {
      return defaultValue
    }

    return queryParameter(key, defaultValue)
  }

  return {
    resample_frequency: set('resample_frequency', 'M', configuration),
    max_number_of_players: set('max_number_of_players', 10, configuration),
    asset_diversification_control: set(
      'asset_diversification_control',
      'L1',
      configuration,
    ),
    lifetime_risk_control: Boolean(
      set('lifetime_risk_control', false, configuration),
    ),
    trend_risk_control: Boolean(set('trend_risk_control', true, configuration)),
    lookback_period: set('lookback_period', 7, configuration),
    risk_control_periods: set('risk_control_periods', 12, configuration),
    target_volatility: set('target_volatility', 15, configuration),
    sharpe_threshold: set('sharpe_threshold', 0, configuration),
    leverage: set('leverage', 1, configuration),
    optimization_type: set('optimization_type', 'MRP', configuration),
    start_date: set('start_date', '2005-01-01', configuration),
    chaos_monkey_percentage: set('chaos_monkey_percentage', 0, configuration),
    how_often_to_optimize: set('how_often_to_optimize', 'M', configuration),

    seasonality_risk_control: set('seasonality_risk_control', 1, configuration),
    trend_risk_mechanism: set('trend_risk_mechanism', 'pattern', configuration),
    risk_map: set(
      'risk_map',
      '0.5,-0.2,0.5,-0.1,-0.1,0,-0.1,0,0.2,0,0.2,0',
      configuration,
    ),
    hmm_map: set('hmm_map', '1,0,1,1,0,1', configuration),
    asset_volatility_control: Boolean(
      set('asset_volatility_control', true, configuration),
    ),
    portfolio_volatility_control: Boolean(
      set('portfolio_volatility_control', true, configuration),
    ),
    risk_control_setting: set('risk_control_setting', 1, configuration),
  }
}
