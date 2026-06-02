<script setup lang="ts">
// Phase 1 placeholder. The risk-capture flow lands here in phase 4.
definePageMeta({ layout: 'onboarding' })
</script>

<template>
  <div class="text-center">
    <h1 class="font-display text-3xl font-medium text-ink">
      Welcome to ElixirFolio
    </h1>
    <p class="mt-3 text-soft">
      Most people do not lose to bad picks. They lose by selling at the bottom.
    </p>
    <UButton
      to="/build"
      class="mt-6"
      color="primary"
      size="lg"
    >
      Continue
    </UButton>
  </div>
</template>
