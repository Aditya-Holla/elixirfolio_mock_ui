<script setup lang="ts">
</script>

<template>
  <ReportPageTemplate
    title="Monthly Returns (Hypothetical)"
    purpose="To illustrate short-term variability and how the model has historically behaved during periods of market stress."
  >
    <template #content>
      <div class="space-y-4">
        <p>
          This table presents <strong>simulated monthly returns</strong> for the model based on historical market
          data. Results shown are <strong>hypothetical</strong> and do not represent actual trading or client accounts.
          Performance does not include fees, commissions, or trading slippage.
        </p>
        <p>
          Monthly results reflect the application of the model's rules for selecting and evaluating and reweighting model components
          over time, including generating reduced simulated weights to assets that no longer meet the model's performance or
          risk criteria. Outcomes will vary from month to month, and the model is not designed to
          outperform the benchmark in every period.
        </p>

        <slot name="returns_table" />
      </div>
    </template>
  </ReportPageTemplate>
</template>
