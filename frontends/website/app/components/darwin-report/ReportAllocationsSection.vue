<script setup lang="ts">
</script>

<template>
  <ReportPageTemplate
    title="Allocations"
    subtitle="Allocations over time"
    purpose="To show how portfolio exposures evolve over time as player behavior and market conditions change."
  >
    <template #content>
      <div class="space-y-4">
        <p>
          This chart illustrates how simulated model weights across different components (players) varied over time under predefined rules. The weights shown are derived from evaluations of historical performance and risk characteristics across both shorter-term and longer-term horizons.
        </p>
        <p>
          Rather than remaining static, the model-generated weights varied as market conditions changed and as different components historically exhibited differing return and risk characteristics.
        </p>

        <h3 class="section-subheading">
          Interpreting Allocation Changes
        </h3>
        <p>
          Variations in simulated weights reflect the model’s rules-based framework:
        </p>
        <ul class="section-list">
          <li>Components exhibiting more favorable historical risk-adjusted behavior historically coincided with higher simulated weights.</li>
          <li>Components with weaker historical characteristics coincided with lower simulated weights.</li>
          <li>During certain periods, the framework historically coincided with higher simulated cash weightings based on observed risk conditions.</li>
        </ul>
        <p>
          Simulated weights also reflect how components historically interacted with one another within the model framework. A balanced mix of components illustrates how different inputs contributed to return and volatility characteristics across market environments.
        </p>
        <p>
          The stacked allocation view highlights how simulated exposure was distributed across components over time. Changes in weights reflect differences in historical performance, risk characteristics, and interaction effects as evaluated under the model’s predefined rules.
        </p>

        <slot name="allocation" />
      </div>
    </template>
  </ReportPageTemplate>
</template>
