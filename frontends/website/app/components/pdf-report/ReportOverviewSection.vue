<script setup lang="ts">
</script>

<template>
  <ReportPageTemplate
    disable-toggle
    title="Moneyball Investment Philosophy"
    subtitle="Illustrating a rules-based analytical framework"
  >
    <template #content>
      <!-- Section Title -->
      <h2 class="text-2xl font-bold text-slate-700">
        Winning by Not Losing
      </h2>
      <p class="text-sm italic text-slate-500 mt-1">
        "Most games are lost, not won." — Casey Stengel, Hall of Fame Manager, New York Yankees
      </p>

      <hr class="my-6 border-slate-300">

      <div class="space-y-4">
        <p>
          This section uses a “Moneyball” analogy to describe the analytical framework underlying the model’s construction. Rather than relying on forecasts, narratives, or discretionary judgment, the framework applies quantitative criteria to evaluate historical return and risk characteristics across a defined universe of assets.
          Within this framework:
        </p>
        <ul class="section-list">
          <li>“Players” refer to individual stocks, ETFs, or strategy representations evaluated by the model.</li>
          <li>Player statistics are derived from historical financial and market data.</li>
          <li>“Winning” refers to exhibiting more consistent risk-adjusted behavior in historical model evaluations, rather than maximizing short-term returns.</li>
          <li>Roster construction refers to the organization of components within the model framework based on observed historical characteristics.</li>
        </ul>
        <p>
          Under predefined, rules-based assumptions, the model generates simulated relative weights that may vary over time based on how components historically interacted with different market environments. Components exhibiting higher variability or weaker historical risk characteristics historically coincided with lower simulated weightings, while those exhibiting more stable historical behavior coincided with higher simulated weightings, according to the model’s predefined rules.
        </p>
        <p>
          By emphasizing historical evidence rather than narrative or prediction, this framework illustrates how quantitative signals can be used to describe patterns of return and risk in a systematic manner. This discussion is provided for informational and analytical purposes only and does not constitute investment advice or a recommendation.
        </p>
      </div>

      <!-- Level 0 Models -->
      <div class="space-y-4 mt-8">
        <h3 class="section-subheading-bordered">
          Level 0 Models (SMAi Strategies)
        </h3>
        <p>
          Level 0 models (SMAi) are foundational, rules-based analytical models characterized by predefined risk postures, such as aggressive, defensive, or market-neutral. In traditional portfolio construction terminology, these models may also be referred to as “sleeves,” reflecting their role as distinct analytical components within a broader multi-model framework.
        </p>
        <p>
          Each Level 0 model evaluates a predefined universe of representative stocks and exchange-traded funds (ETFs) spanning equities, fixed income, gold, and the U.S. dollar. Using systematic criteria, the framework generates simulated allocation outputs based on observed historical risk and performance characteristics over time.
        </p>
        <p>
          Within a Level 0 model, assets exhibiting more stable historical risk-adjusted behavior historically coincided with higher simulated weightings, while less consistent contributors coincided with lower simulated weightings. At this level, the analysis focuses on illustrating historical risk characteristics and drawdown behavior within a defined risk framework, rather than aggressive return maximization.
        </p>
      </div>

      <!-- Level 1 Models -->
      <div class="space-y-4 mt-8">
        <h3 class="section-subheading-bordered">
          Level 1 Models (UMAi Portfolios)
        </h3>
        <p>
          Level 1 models (UMAi) operate at an aggregate level above Level 0 models and do not allocate directly to individual securities. Instead, they generate simulated relative weights across multiple Level 0 models, each representing a distinct analytical risk posture or style of exposure.
        </p>
        <p>
          Each underlying Level 0 model continues to operate independently under its own predefined rules. The Level 1 framework evaluates comparative historical behavior across Level 0 models and computes simulated weights based on observed stability, consistency, and risk-adjusted characteristics. This process occurs without modifying the internal logic of the Level 0 models.
        </p>
      </div>

      <!-- Model Portfolio -->
      <div class="space-y-4 mt-8">
        <h3 class="section-subheading-bordered">
          Model Portfolio (Presentation and Use)
        </h3>
        <p>
          References to a “model” reflect a rules-driven aggregation of analytical outputs maintained under predefined, systematic methodologies. The model is presented for research, analytical, and educational purposes only. Results shown represent model-derived historical outputs and do not reflect actual client performance or the effects of execution, trading costs, taxes, fees, liquidity constraints, or account-specific considerations.
        </p>
        <p>
          The model does not constitute an investment product, personalized investment advice, or a recommendation or offer to buy or sell securities. Any implementation of model-derived outputs requires the involvement and fiduciary oversight of a registered investment adviser.
        </p>
      </div>
    </template>
  </ReportPageTemplate>
</template>
