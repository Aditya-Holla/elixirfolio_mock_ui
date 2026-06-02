<script setup lang="ts">
</script>

<template>
  <div class="min-h-screen flex flex-col">
    <nav>
      <UContainer class="flex justify-end py-4">
        <ThemeToggle />
      </UContainer>
    </nav>

    <slot />
  </div>
</template>

<style scoped>

</style>
