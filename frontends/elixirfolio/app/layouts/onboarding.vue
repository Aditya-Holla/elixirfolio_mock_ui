<script setup lang="ts">
// A calm, centered canvas for the first-run flow. No sidebar, one decision per
// screen.
</script>

<template>
  <div class="flex min-h-screen flex-col bg-paper text-ink">
    <header class="flex items-center gap-2.5 px-8 py-6">
      <span class="flex size-8 items-center justify-center rounded-lg bg-sage">
        <svg
          viewBox="0 0 24 24"
          class="size-5 text-forest"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
        >
          <path d="M12 20V10" />
          <path d="M12 10c0-3 2-5 6-5 0 4-3 6-6 5Z" />
          <path d="M12 14c0-2.5-1.7-4-5-4 0 3 2.5 4.5 5 4Z" />
        </svg>
      </span>
      <span class="font-display text-xl font-medium tracking-tight text-ink">ElixirFolio</span>
    </header>
    <div class="flex flex-1 items-center justify-center px-6 pb-16">
      <div class="w-full max-w-xl">
        <slot />
      </div>
    </div>
  </div>
</template>
