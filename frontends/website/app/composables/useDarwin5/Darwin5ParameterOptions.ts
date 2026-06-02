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

  const chaosMonkeyPercentageOptions = [
    { label: 'No Chaos', value: 0 },
    { label: 'Minimal Chaos', value: 0.01 },
    { label: 'Medium Chaos', value: 0.03 },
    { label: 'High Chaos', value: 0.05 },
  ]

  const chaosTypeOptions = [
    { label: 'Unsystematic', value: 'unsystematic' },
    { label: 'Systematic', value: 'systematic' },
  ]

  const riskLevelOptions = [
    { label: 'Conservative', value: 'conservative' },
    { label: 'Moderate', value: 'moderate' },
    { label: 'Growth', value: 'growth' },
    { label: 'Aggressive', value: 'aggressive' },
    { label: 'Very Aggressive', value: 'very-aggressive' },
  ]

  const selectedRiskLevelOptions = (riskLevels: string[]): selectionOption<string>[] => {
    return riskLevels.map((riskLevel: string) =>
      riskLevelOptions.find((riskLevelOption: selectionOption<string>) => riskLevelOption.value === riskLevel),
    )
  }

  const periodOptions = [
    { label: '1Y', period: 1 },
    { label: '2Y', period: 2 },
    { label: '3Y', period: 3 },
    { label: '5Y', period: 5 },
    { label: 'MAX', period: null },
  ]

  const slippageOptions = [
    { label: '0 %', value: 0 },
    { label: '0.5 %', value: 0.005 },
    { label: '1 %', value: 0.01 },
    { label: '2 %', value: 0.02 },
    { label: '2.5 %', value: 0.025 },
  ]

  return {
    riskLevelOptions,
    corePlayerTypeOptions,
    booleanOptions,
    chaosMonkeyPercentageOptions,
    chaosTypeOptions,
    periodOptions,
    slippageOptions,
    selectedRiskLevelOptions,
  }
}
