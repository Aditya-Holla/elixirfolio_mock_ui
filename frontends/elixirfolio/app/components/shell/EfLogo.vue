<script setup lang="ts">
// The ElixirFolio mark: three stacked leaf blades (an abstract E) with a rising
// gradient arrow sweeping up and to the right. `dark` flips the wordmark to white
// for dark surfaces.
withDefaults(defineProps<{ dark?: boolean }>(), { dark: false })
</script>

<template>
  <span class="inline-flex items-center gap-2.5">
    <svg
      class="size-9 shrink-0"
      viewBox="0 0 96 96"
      fill="none"
      aria-hidden="true"
    >
      <defs>
        <linearGradient
          id="ef-arrow-grad"
          x1="18"
          y1="80"
          x2="84"
          y2="16"
          gradientUnits="userSpaceOnUse"
        >
          <stop
            offset="0"
            stop-color="#9cbd95"
          />
          <stop
            offset="0.55"
            stop-color="#4f7d4f"
          />
          <stop
            offset="1"
            stop-color="#274a2c"
          />
        </linearGradient>
      </defs>
      <!-- three leaf blades -->
      <g fill="#274a2c">
        <path d="M14 26c12-6 25-6 36-1-11 6-24 6-36 3a1.4 1.4 0 0 1 0-2Z" />
        <path d="M14 43c14-6 30-6 43 0-13 6-29 6-43 2a1.4 1.4 0 0 1 0-2Z" />
        <path d="M14 60c12-6 25-6 36-1-11 6-24 6-36 3a1.4 1.4 0 0 1 0-2Z" />
      </g>
      <!-- rising arrow -->
      <path
        d="M20 70C45 74 63 56 72 31"
        stroke="url(#ef-arrow-grad)"
        stroke-width="11"
        stroke-linecap="round"
      />
      <path
        fill="#274a2c"
        d="M83 16 64 21 78 37Z"
      />
    </svg>
    <span
      class="font-display text-xl font-bold tracking-tight"
      :class="dark ? 'text-white' : 'text-ink'"
    >ElixirFolio</span>
  </span>
</template>
