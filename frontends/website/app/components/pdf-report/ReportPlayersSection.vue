<script setup lang="ts">
</script>

<template>
  <ReportPageTemplate
    title="Model Components (Players)"
    subtitle="Eligible assets used in the Darwin model framework"
    purpose="To describe what qualifies as an eligible component within the model framework."
  >
    <template #content>
      <div class="space-y-4">
        <p>
          The model is constructed from a defined set of eligible components ("players"), which may include stocks, ETFs,
          sleeves, or strategy representations. Each component reflects a distinct historical return and risk profile within the model.
        </p>
        <p>
          Eligibility criteria are defined in advance to maintain consistency. Once included, components are evaluated using the model's
          rules, and simulated allocations adjust over time based on observed historical behavior.
        </p>

        <slot name="players_table" />
      </div>
    </template>
  </ReportPageTemplate>
</template>
