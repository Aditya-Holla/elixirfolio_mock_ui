<script setup lang="ts">
</script>

<template>
  <ReportPageTemplate
    title="Fear & Greed Analysis – Monthly"
    subtitle="Illustrating short-term model behavior under different market conditions"
    purpose="To illustrate how the model has historically behaved relative to the benchmark over short time horizons associated with different market conditions."
  >
    <template #content>
      <div class="space-y-4">
        <p>
          This analysis compares the model's simulated returns to the benchmark on a <strong>monthly basis</strong>, treating each
          month as a single observation. The objective is to show how frequently the model has outperformed or
          underperformed the benchmark over shorter time horizons, without implying consistent short-term outperformance.
        </p>
        <p>
          Market behavior is often described in terms of “fear” and “greed,” reflecting differences in risk aversion across market environments.
          Under predefined rules, the model’s historical returns are compared to benchmark returns across observed periods. The results summarize
          whether model returns were greater than or less than benchmark returns during those periods and are provided for informational and illustrative purposes only.
        </p>

        <h3 class="section-subheading">
          Interpreting the Results
        </h3>
        <p>
          The scatter chart illustrates how the model behaved relative to the benchmark across different
          market conditions:
        </p>
        <ul class="section-list">
          <li>Periods where both the market and model declined illustrate simulated defensive behavior during market stress.</li>
          <li>Periods where the market advanced but the model lagged illustrate instances of reduced participation during rapid market advances.</li>
          <li>Periods where the model declined less than the benchmark during market stress illustrate relative downside moderation.</li>
        </ul>

        <slot name="fear_greed_analysis_monthly" />
      </div>
    </template>
  </ReportPageTemplate>
</template>
