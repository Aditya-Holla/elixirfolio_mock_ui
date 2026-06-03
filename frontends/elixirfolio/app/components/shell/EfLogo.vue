<script setup lang="ts">
// The ElixirFolio mark: a green rounded square with a hollow ring inside, plus
// the wordmark. `dark` flips the wordmark to white for dark surfaces.
withDefaults(defineProps<{ dark?: boolean }>(), { dark: false })
</script>

<template>
  <span class="inline-flex items-center gap-2.5">
    <span class="flex size-8 items-center justify-center rounded-[9px] bg-sage">
      <span class="size-3 rounded-[4px] border-[2.5px] border-white" />
    </span>
    <span
      class="font-display text-xl font-bold tracking-tight"
      :class="dark ? 'text-white' : 'text-ink'"
    >Elixirfolio</span>
  </span>
</template>
