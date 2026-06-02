<script setup lang="ts">
</script>

<template>
  <ReportPageTemplate
    title="Fear & Greed Analysis – Yearly"
    subtitle="Illustrating longer-term model behavior across market cycles"
    purpose="To illustrate how outcomes differ when simulated results are viewed over longer time horizons, reducing the influence of short-term variability."
  >
    <template #content>
      <div class="space-y-4">
        <p>
          This analysis evaluates the model's simulated behavior <strong>on an annual basis</strong>, treating each year as a
          single observation. While the monthly Fear & Greed analysis highlights short-term variability, the
          yearly view illustrates how observed patterns change when the time horizon is extended.
        </p>
        <p>
          By aggregating results annually, this view reduces short-term noise and highlights the
          model's historical behavior relative to the benchmark across full market cycles.
        </p>

        <h3 class="section-subheading">
          Interpreting the Results
        </h3>
        <p>
          The bar chart compares simulated annual model returns with the benchmark:
        </p>
        <ul class="section-list">
          <li><strong>Green bars</strong> represent years in which the model exhibited higher returns than the benchmark and the magnitude of that difference.</li>
          <li><strong>Orange bars</strong> represent years in which the model exhibited lower returns than the benchmark and the magnitude of that difference.</li>
        </ul>
        <p>
          The win–loss figures summarize the number of years in which the model outperformed versus
          underperformed the benchmark. These results are intended to describe historical behavioral tendencies
          observed in the simulation and do not imply superiority or predict future outcomes.
        </p>

        <slot name="fear_greed_analysis_yearly" />
      </div>
    </template>
  </ReportPageTemplate>
</template>
