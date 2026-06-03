<script setup lang="ts">
// A calm, centered canvas for the first-run flow. No sidebar, one decision per
// screen.
</script>

<template>
  <div class="flex min-h-screen flex-col bg-paper text-ink">
    <header class="px-8 py-6">
      <EfLogo />
    </header>
    <div class="flex flex-1 items-center justify-center px-6 pb-16">
      <div class="w-full max-w-xl">
        <slot />
      </div>
    </div>
  </div>
</template>
