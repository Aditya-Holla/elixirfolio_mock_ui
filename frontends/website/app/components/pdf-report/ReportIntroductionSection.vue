<script setup lang="ts">
</script>

<template>
  <ReportPageTemplate
    disable-toggle
    subtitle="Fact Sheet"
    purpose="This fact sheet is designed for financial professionals to understand how the strategy is constructed and how it has historically behaved across different market environments. Each page pairs a specific analysis with a corresponding visual to communicate behavior, not predictions."
  >
    <template #title>
      <slot name="title">
        Introduction
      </slot>
    </template>

    <template #content>
      <slot name="info_table" />

      <div
        v-if="$slots.description"
        class="mt-8"
      >
        <h3 class="section-subheading-bordered">
          Description
        </h3>
        <slot name="description" />
      </div>
    </template>
  </ReportPageTemplate>
</template>
