<script setup lang="ts">
// The authenticated app shell: a left sidebar plus the scrolling main column.
</script>

<template>
  <div class="flex min-h-screen bg-paper text-ink">
    <ShellAppSidebar class="sticky top-0 h-screen" />
    <main class="min-w-0 flex-1 overflow-x-hidden">
      <slot />
    </main>
  </div>
</template>
