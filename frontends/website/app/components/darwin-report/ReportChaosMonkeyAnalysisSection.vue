<script setup lang="ts">
</script>

<template>
  <ReportPageTemplate
    title="Chaos Monkey Analysis"
    subtitle="Illustrating sensitivity of simulated model behavior to randomized conditions"
    purpose="To examine how sensitive the model's simulated outcomes are to unfavorable or randomized variations in historical inputs."
  >
    <template #content>
      <div class="space-y-4">
        <p>
          The Chaos Monkey Analysis applies controlled randomization to selected historical inputs and evaluates how the model's rules respond
          under alternative simulated paths. Rather than relying on a single historical sequence, this analysis illustrates how simulated results vary when
          assumptions about timing and returns are altered.
        </p>

        <h3 class="section-subheading">
          How the Analysis Works
        </h3>
        <p>
          The Chaos Monkey framework generates multiple alternative simulated paths by applying adverse or randomized variations to selected
          components within the model framework, while preserving the underlying structure and rules of the model.
        </p>
        <p>
          The resulting simulated outcomes are compared with a baseline simulation to observe differences in characteristics such as return, volatility,
          drawdown, and recovery behavior.
        </p>

        <p>
          The comparison illustrates how the model's simulated behavior changes as uncertainty increases:
        </p>
        <ul class="section-list">
          <li>The <strong>baseline</strong> represents the original historical simulation.</li>
          <li>The <strong>chaos scenarios</strong> represent simulations in which selected assumptions are intentionally altered to explore sensitivity to less favorable conditions.</li>
        </ul>
        <p>
          Observed differences reflect how the model's rules interacted with altered historical inputs and do not represent actual trading or
          investment results.
        </p>

        <slot name="chaos_monkey_analysis" />
      </div>
    </template>
  </ReportPageTemplate>
</template>
