export default function () {
  const corePlayerTypeOptions = [
    {
      label: 'Stocks/ ETF\'s',
      value: 'ticker',
    },
    {
      label: 'MSD Strategies',
      value: 'mte-strategy',
    },
    { label: 'UXWP Strategies', value: 'ux-wealth-strategy' },
  ]

  const booleanOptions = [
    { label: 'Yes', value: true },
    { label: 'No', value: false },
  ]

  const assetDiversificationControlOptions = [
    { label: 'None', value: 'none' },
    { label: 'Level 1', value: 'L1' },
  ]

  const chaosMonkeyPercentageOptions = [
    { label: 'No Chaos', value: 0 },
    { label: 'Minimal Chaos', value: 1 },
    { label: 'Medium Chaos', value: 2 },
    { label: 'High Chaos', value: 3 },
    { label: 'Extreme Chaos', value: 15 },
  ]

  const dataSamplingMap = {
    MM: {
      lookback_period: 7,
      risk_control_periods: 12,
      sharpe_threshold: 0,
      risk_control_setting: 1,
    },
    DM: {
      lookback_period: 150,
      risk_control_periods: 360,
      sharpe_threshold: 0,
      risk_control_setting: 1,
    },
    DW: {
      lookback_period: 150,
      risk_control_periods: 360,
      sharpe_threshold: 0,
      risk_control_setting: 1,
    },
    DQ: {
      lookback_period: 24,
      risk_control_periods: 24,
      sharpe_threshold: 0,
      risk_control_setting: 1,
    },
    MQ: {
      lookback_period: 24,
      risk_control_periods: 24,
      sharpe_threshold: 0,
      risk_control_setting: 1,
    },
    MY: {
      lookback_period: 24,
      risk_control_periods: 24,
      sharpe_threshold: -1,
      risk_control_setting: 0,
    },
  }

  const dataSamplingOptions = Object.keys(dataSamplingMap).map(
    _dataSampling => ({
      label: _dataSampling,
      value: _dataSampling,
    }),
  )

  const trendRiskMechanismOptions = [
    { label: 'HMM (Beta)', value: 'hmm' },
    { label: 'Pattern Recognition', value: 'pattern' },
    { label: 'Pattern + HMM (Beta)', value: 'pattern-hmm' },
  ]

  return {
    corePlayerTypeOptions,
    booleanOptions,
    assetDiversificationControlOptions,
    chaosMonkeyPercentageOptions,
    dataSamplingOptions,
    trendRiskMechanismOptions,
    dataSamplingMap,
  }
}
