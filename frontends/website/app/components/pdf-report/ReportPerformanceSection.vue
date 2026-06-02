<script setup lang="ts">
</script>

<template>
  <ReportPageTemplate
    title="Performance (Hypothetical)"
    subtitle="Growth of $1 and Monthly Drawdown"
    purpose="To visualize how the model has historically behaved and managed drawdowns relative to the benchmark."
  >
    <template #content>
      <div class="space-y-4">
        <p>
          The performance and drawdown charts illustrate the model's simulated historical behavior using
          historical market data. Results shown are hypothetical and do not reflect actual trading, fees,
          commissions, or slippage.
        </p>
        <p>
          Rather than focusing solely on cumulative growth, these charts are intended to highlight how the
          model has historically behaved during market declines and recovery periods. The drawdown view
          emphasizes the magnitude and duration of the model declines, providing context around downside risk
          and resilience relative to the benchmark.
        </p>
        <p>
          Key metrics shown alongside the charts help frame this behavior:
        </p>

        <ul class="section-list">
          <li>
            <strong>Compound Annual Growth Rate (CAGR):</strong>
            The annualized rate of return over the period shown, assuming reinvestment of gains.
          </li>
          <li>
            <strong>Volatility (Standard Deviation):</strong>
            A measure of return variability over time, used as a proxy for risk.
          </li>
          <li>
            <strong>Maximum Drawdown:</strong>
            The largest peak-to-trough decline observed during the analysis period.
          </li>
          <li>
            <strong>Sharpe Ratio:</strong>
            A measure of return per unit of volatility.
          </li>
          <li>
            <strong>MAR Ratio:</strong>
            A comparison of annualized return to maximum drawdown, highlighting return relative to downside exposure.
          </li>
          <li>
            <strong>Recovery Months:</strong>
            The number of months required for the model to recover from its largest drawdown and return to its prior peak.
          </li>
        </ul>

        <slot name="performance_chart" />
      </div>
    </template>
  </ReportPageTemplate>
</template>
