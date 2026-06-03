<script setup lang="ts">
// The authenticated app shell: a top cadence nav over a centered content column.
</script>

<template>
  <div class="min-h-screen bg-paper text-ink">
    <EfTopNav />
    <main class="mx-auto max-w-7xl">
      <slot />
    </main>
  </div>
</template>
