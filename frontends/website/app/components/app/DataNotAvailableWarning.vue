<template>
  <div class="flex flex-col items-center justify-center gap-4 py-12 px-6 text-center">
    <div class="flex items-center justify-center size-16 rounded-full bg-warning/10">
      <UIcon
        name="i-lucide-server-off"
        class="text-warning size-8"
      />
    </div>
    <div class="space-y-1">
      <p class="text-base font-semibold text-slate-700 dark:text-slate-200">
        Data Unavailable
      </p>
      <p class="text-sm text-slate-400 dark:text-slate-500">
        We couldn't load this data. Please try again later.
      </p>
    </div>
  </div>
</template>

<script setup lang="ts"></script>
