// Translates the one risk input the user ever sets (their drawdown limit, in
// percent) into the Darwin v5 optimization parameters. This is the single most
// important behavioral wiring in the product: the limit the user can emotionally
// survive becomes the hard boundary Darwin sizes the team to.
//
// Why these parameters: the v5 engine does not expose a literal "max drawdown"
// knob. It controls risk through a volatility target plus a risk band. For a
// diversified, risk-managed portfolio, the full peak-to-trough drawdown over a
// cycle runs roughly 1.8 to 2.2 times the annualized volatility. So to hold a
// portfolio inside a drawdown of L percent, we target an annualized volatility
// of about L / 2. We also pick the risk band that matches that volatility.
//
// Param keys verified against the v5 schema (StrategyConfiguration.php):
// target_portfolio_volatility, risk_level_for_optimization, risk_levels.

export interface RiskParameters {
  target_portfolio_volatility: number // decimal, e.g. 0.10
  risk_level_for_optimization: string
  risk_levels: string[]
}

const DRAWDOWN_TO_VOLATILITY = 0.5 // volatility target is about half the drawdown limit

export function useRiskMapping() {
  // drawdownLimit is a percent (5 to 40). Returns engine parameters.
  const toParameters = (drawdownLimitPercent: number): RiskParameters => {
    const limit = Math.min(40, Math.max(5, drawdownLimitPercent))
    // Volatility target as a decimal, with a sane floor and ceiling.
    const volTarget = Math.min(0.22, Math.max(0.03, (limit / 100) * DRAWDOWN_TO_VOLATILITY))

    let band: string
    if (volTarget <= 0.07) band = 'conservative'
    else if (volTarget <= 0.12) band = 'moderate'
    else if (volTarget <= 0.17) band = 'growth'
    else band = 'aggressive'

    return {
      target_portfolio_volatility: Number(volTarget.toFixed(4)),
      risk_level_for_optimization: band,
      risk_levels: [band],
    }
  }

  // A plain-English label for the band, used in copy.
  const bandLabel = (drawdownLimitPercent: number): string => {
    return toParameters(drawdownLimitPercent).risk_level_for_optimization
  }

  return { toParameters, bandLabel }
}
