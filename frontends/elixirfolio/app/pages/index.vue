<script setup lang="ts">
// Entry point. Sends the user to the draft room. Onboarding gating is layered
// on in a later phase.
definePageMeta({ layout: false })

onMounted(() => {
  navigateTo('/portfolio')
})
</script>

<template>
  <div class="flex min-h-screen items-center justify-center bg-paper text-faint">
    Loading ElixirFolio.
  </div>
</template>
