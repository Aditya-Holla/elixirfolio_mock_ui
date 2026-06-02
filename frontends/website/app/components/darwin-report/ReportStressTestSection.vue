<script setup lang="ts">
</script>

<template>
  <ReportPageTemplate
    title="Stress Test Analysis"
    subtitle="Model portfolio behavior during historical market stress events"
    purpose="This analysis is designed to illustrate the potential downside characteristics of the model under adverse market conditions and
          to provide context for how the model has historically behaved during periods of market stress. It complements standard performance
          metrics by focusing specifically on simulated outcomes during historically challenging environments."
  >
    <template #content>
      <div class="space-y-4">
        <p>
          The stress test illustrates how the model’s predefined rules would have evaluated historical market data during selected market downturns relative to the benchmark. These scenarios provide perspective on downside behavior observed across prior stress periods.
        </p>
        <p>
          During these periods, the model-generated outputs historically coincided with lower simulated weightings for assets exhibiting weaker risk or return characteristics and higher simulated weightings for assets exhibiting more defensive or lower-volatility behavior, based on the model’s predefined criteria. Results shown are model-derived, based on historical market data, and are provided for illustrative purposes only. Past performance is not indicative of future results.
        </p>
        <p>
          This analysis re-applies the model’s rules to historical periods of significant market turbulence to describe patterns of downside and recovery behavior. The results reflect historical model behavior and do not represent actual trading or investment results.
        </p>

        <h3 class="section-subheading">
          How the Analysis Works
        </h3>
        <p>
          The stress test applies the model's allocation and rebalancing rules to historical periods
          characterized by sharp market declines, elevated volatility, or prolonged downturns. These
          scenarios include events such as financial crises, market corrections, and other periods of
          significant market stress.
        </p>
        <p>
          The analysis evaluates key measures including maximum drawdown, time to recovery, and relative
          behavior compared to broad market benchmarks during each stress period.
        </p>

        <h3 class="section-subheading">
          Interpreting the Results
        </h3>
        <p>
          The stress test results highlight:
        </p>
        <ul class="section-list">
          <li><strong>Drawdown magnitude</strong> — The extent of simulated declines observed during each stress period.</li>
          <li><strong>Recovery behavior</strong> — The length of time required for the model to return to prior peaks following simulated declines.</li>
          <li><strong>Relative resilience</strong> — How the model's simulated behavior compared with market benchmarks during periods of stress.</li>
        </ul>
        <p>
          Observed differences in drawdown size or recovery duration reflect how the model's rules
          interacted with historical market conditions. Results are based on simulated historical data and are
          provided for illustrative purposes only. Past performance is not indicative of future results.
        </p>

        <slot name="stress_test_analysis" />
      </div>
    </template>
  </ReportPageTemplate>
</template>
