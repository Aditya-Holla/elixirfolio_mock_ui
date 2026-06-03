<script setup lang="ts">
// The ElixirFolio mark: three leaf blades (an abstract E) with a bold gradient
// arrow rising through them. `dark` flips the wordmark to white on dark surfaces.
withDefaults(defineProps<{ dark?: boolean }>(), { dark: false })
</script>

<template>
  <span class="inline-flex items-center gap-2.5">
    <svg
      class="size-9 shrink-0"
      viewBox="10 12 76 64"
      fill="none"
      aria-hidden="true"
    >
      <defs>
        <linearGradient
          id="ef-arrow-grad"
          x1="22"
          y1="74"
          x2="80"
          y2="18"
          gradientUnits="userSpaceOnUse"
        >
          <stop
            offset="0"
            stop-color="#7ba271"
          />
          <stop
            offset="1"
            stop-color="#2c5132"
          />
        </linearGradient>
      </defs>
      <!-- three leaf blades -->
      <g fill="#2c5132">
        <path d="M15 25c11-6 23-6 33-1-10 6-22 6-33 3a1.4 1.4 0 0 1 0-2Z" />
        <path d="M15 42c13-6 28-6 40 0-12 6-27 6-40 2a1.4 1.4 0 0 1 0-2Z" />
        <path d="M15 59c11-6 23-6 33-1-10 6-22 6-33 3a1.4 1.4 0 0 1 0-2Z" />
      </g>
      <!-- bold rising arrow -->
      <path
        d="M22 68C46 73 64 55 72 31"
        stroke="url(#ef-arrow-grad)"
        stroke-width="12"
        stroke-linecap="round"
      />
      <path
        fill="#2c5132"
        d="M84 15 65 20 79 38Z"
      />
    </svg>
    <span
      class="font-display text-xl font-bold tracking-tight"
      :class="dark ? 'text-white' : 'text-ink'"
    >ElixirFolio</span>
  </span>
</template>
