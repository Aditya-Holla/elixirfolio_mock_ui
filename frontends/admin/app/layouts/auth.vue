<script setup lang="ts">

</script>

<template>
  <div class="min-h-screen flex">
    <UContainer class="flex-1 flex relative items-center justify-center bg-neutral-100 dark:bg-neutral-900 bg-pattern">
      <div class="absolute top-0 left-0 w-full h-full dark:bg-neutral-900 opacity-50 dark:opacity-98 z-10" />
      <div class="z-20 flex flex-col items-center">
        <AppLogo img-class="h-40" />
      </div>
    </UContainer>

    <div class="flex-1 flex flex-col">
      <nav class="absolute top-0 right-0">
        <UContainer class="justify-end py-4">
          <ThemeToggle />
        </UContainer>
      </nav>
      <main class="flex-1 flex">
        <slot />
      </main>
      <div class="text-xs text-center px-8 py-2 text-dimmed">
        &copy; {{ (new Date).getFullYear() }} MyStockDNA. All rights reserved.
      </div>
    </div>
  </div>
</template>

<style scoped>
.bg-pattern {
  background-image: url("data:image/svg+xml,%3Csvg width='84' height='48' viewBox='0 0 84 48' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M0 0h12v6H0V0zm28 8h12v6H28V8zm14-8h12v6H42V0zm14 0h12v6H56V0zm0 8h12v6H56V8zM42 8h12v6H42V8zm0 16h12v6H42v-6zm14-8h12v6H56v-6zm14 0h12v6H70v-6zm0-16h12v6H70V0zM28 32h12v6H28v-6zM14 16h12v6H14v-6zM0 24h12v6H0v-6zm0 8h12v6H0v-6zm14 0h12v6H14v-6zm14 8h12v6H28v-6zm-14 0h12v6H14v-6zm28 0h12v6H42v-6zm14-8h12v6H56v-6zm0-8h12v6H56v-6zm14 8h12v6H70v-6zm0 8h12v6H70v-6zM14 24h12v6H14v-6zm14-8h12v6H28v-6zM14 8h12v6H14V8zM0 8h12v6H0V8z' fill='%23f3f3f3' fill-opacity='1' fill-rule='evenodd'/%3E%3C/svg%3E");
}
</style>
