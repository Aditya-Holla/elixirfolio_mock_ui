<script setup lang="ts">
</script>

<template>
  <ReportPageTemplate
    title="Model Components (Players) Contribution Analysis"
    subtitle="Evaluating how model components have historically influenced simulated return and risk characteristics"
    purpose="To examine how different model components (&quot;players&quot;) have historically contributed to simulated return and risk characteristics within the model framework."
  >
    <template #content>
      <div class="space-y-4">
        <p>
          This analysis evaluates how each model component has historically influenced the model's behavior over
          the past five years, with a focus on its relationship to both return and volatility rather than on standalone performance.
        </p>

        <h3 class="section-subheading">
          Contribution Framework
        </h3>
        <p>
          Each model component's historical behavior is evaluated relative to a reference line representing a hypothetical
          portfolio with the same return but zero volatility. This provides a consistent basis for comparing how individual
          components have historically influenced simulated return and risk characteristics within the model.
        </p>

        <h3 class="section-subheading">
          Clusters and Diversification
        </h3>
        <p>
          Model portfolio components with similar historical behavior patterns are grouped into <strong>clusters</strong> within the contribution
          plots. A cluster represents components that have exhibited similar behavior under comparable market conditions.
        </p>
        <ul class="section-list">
          <li>Components within the same cluster tend to display overlapping historical behavior.</li>
          <li>Components from different clusters tend to display distinct historical return and risk characteristics.</li>
        </ul>
        <p>
          The distribution of components across clusters is intended to illustrate variation in historical behavior within the model
          portfolio and does not imply optimal allocation or future outcomes.
        </p>

        <slot name="player_contribution" />
      </div>
    </template>
  </ReportPageTemplate>
</template>
